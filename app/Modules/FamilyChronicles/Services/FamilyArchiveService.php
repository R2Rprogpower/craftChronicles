<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Services;

use App\Modules\FamilyChronicles\Models\BiographyAttachment;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

final class FamilyArchiveService
{
    public function __construct(
        private readonly FamilyBiographyService $biography,
        private readonly FamilyGedcomService $gedcom,
    ) {}

    /**
     * Build a self-contained archive in a temporary file.
     *
     * The caller owns the returned path and must delete it after sending.
     */
    public function build(int $userId, FamilyPerson $person): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('ZIP-экспорт недоступен в этом окружении.');
        }

        $payload = $this->biography->build($userId, $person);
        $attachments = $this->attachments($userId, $payload);
        $mediaPaths = $this->mediaPaths($attachments);
        $offlinePayload = $this->withOfflineMediaPaths($payload, $mediaPaths);

        $temporaryPath = tempnam(storage_path('app'), 'family-archive-');
        if ($temporaryPath === false) {
            throw new RuntimeException('Не удалось создать временный файл архива.');
        }

        $zip = new ZipArchive;
        if ($zip->open($temporaryPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($temporaryPath);
            throw new RuntimeException('Не удалось открыть ZIP-архив для записи.');
        }

        try {
            $entries = [];
            $this->addString($zip, $entries, 'data/biography.json', $this->json($offlinePayload));
            $this->addString($zip, $entries, 'data/family-tree.ged', $this->gedcom->export($userId, $person));
            $this->addString($zip, $entries, 'biography.html', view('family-chronicles.biography', [
                'biography' => $offlinePayload,
                'archive' => true,
            ])->render());
            $this->addString($zip, $entries, 'README.txt', $this->readme($person));

            /** @var FilesystemAdapter $disk */
            $disk = Storage::disk('local');
            foreach ($attachments as $attachment) {
                if (! isset($mediaPaths[$attachment->id])) {
                    throw new RuntimeException('Внутренняя ошибка сопоставления медиафайла.');
                }
                if (! $disk->exists($attachment->path)) {
                    throw new RuntimeException("Оригинал файла {$attachment->original_name} отсутствует.");
                }

                $absolutePath = $disk->path($attachment->path);
                $actualSha256 = hash_file('sha256', $absolutePath);
                if ($actualSha256 === false) {
                    throw new RuntimeException("Не удалось проверить файл {$attachment->original_name}.");
                }
                if ($attachment->sha256 !== null && ! hash_equals($attachment->sha256, $actualSha256)) {
                    throw new RuntimeException("Контрольная сумма файла {$attachment->original_name} не совпадает.");
                }
                if (! $zip->addFile($absolutePath, $mediaPaths[$attachment->id])) {
                    throw new RuntimeException("Не удалось добавить файл {$attachment->original_name} в архив.");
                }

                $entries[] = [
                    'path' => $mediaPaths[$attachment->id],
                    'sha256' => $actualSha256,
                    'size' => filesize($absolutePath) ?: 0,
                    'mime_type' => $attachment->mime_type,
                    'attachment_id' => $attachment->id,
                    'original_name' => $attachment->original_name,
                ];
            }

            $manifest = [
                'schema_version' => 1,
                'created_at' => now()->toIso8601String(),
                'person_id' => $person->id,
                'person_name' => $person->name,
                'medical_records_included' => false,
                'entries' => $entries,
            ];
            $this->addString($zip, $entries, 'manifest.json', $this->json($manifest));
        } catch (\Throwable $exception) {
            $zip->close();
            @unlink($temporaryPath);
            throw $exception;
        }

        if (! $zip->close()) {
            @unlink($temporaryPath);
            throw new RuntimeException('Не удалось завершить ZIP-архив.');
        }

        return $temporaryPath;
    }

    /** @param array<string, mixed> $payload
     * @return \Illuminate\Database\Eloquent\Collection<int, BiographyAttachment>
     */
    private function attachments(int $userId, array $payload): \Illuminate\Database\Eloquent\Collection
    {
        $ids = [];
        foreach (['answers', 'events'] as $section) {
            foreach ($payload[$section] ?? [] as $item) {
                foreach ($item['attachments'] ?? [] as $attachment) {
                    $ids[] = (int) $attachment['id'];
                }
            }
        }

        return BiographyAttachment::query()
            ->where('user_id', $userId)
            ->whereIn('id', array_values(array_unique($ids)))
            ->orderBy('id')
            ->get();
    }

    /** @param \Illuminate\Database\Eloquent\Collection<int, BiographyAttachment> $attachments
     * @return array<int, string>
     */
    private function mediaPaths(\Illuminate\Database\Eloquent\Collection $attachments): array
    {
        $paths = [];
        foreach ($attachments as $attachment) {
            $name = Str::of($attachment->original_name)
                ->replaceMatches('/[^\pL\pN._-]+/u', '-')
                ->trim('-')
                ->limit(120, '')
                ->toString();
            $paths[$attachment->id] = 'media/'.$attachment->id.'-'.($name !== '' ? $name : 'file.bin');
        }

        return $paths;
    }

    /** @param array<string, mixed> $payload
     * @param  array<int, string>  $mediaPaths
     * @return array<string, mixed>
     */
    private function withOfflineMediaPaths(array $payload, array $mediaPaths): array
    {
        foreach (['answers', 'events'] as $section) {
            foreach ($payload[$section] ?? [] as $itemIndex => $item) {
                foreach ($item['attachments'] ?? [] as $attachmentIndex => $attachment) {
                    $payload[$section][$itemIndex]['attachments'][$attachmentIndex]['download_url'] =
                        $mediaPaths[(int) $attachment['id']] ?? '';
                }
            }
        }

        return $payload;
    }

    /** @param list<array<string, mixed>> $entries */
    private function addString(ZipArchive $zip, array &$entries, string $path, string $contents): void
    {
        if (! $zip->addFromString($path, $contents)) {
            throw new RuntimeException("Не удалось добавить {$path} в архив.");
        }
        $entries[] = [
            'path' => $path,
            'sha256' => hash('sha256', $contents),
            'size' => strlen($contents),
            'mime_type' => match (pathinfo($path, PATHINFO_EXTENSION)) {
                'json' => 'application/json',
                'ged' => 'text/vnd.gedcom',
                'html' => 'text/html',
                default => 'text/plain',
            },
        ];
    }

    /** @param array<string, mixed> $payload */
    private function json(array $payload): string
    {
        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private function readme(FamilyPerson $person): string
    {
        return "Семейный архив: {$person->name}\n\n"
            ."biography.html — автономная читаемая биография.\n"
            ."data/biography.json — структурированные данные.\n"
            ."data/family-tree.ged — семейное древо GEDCOM 5.5.1.\n"
            ."media/ — оригиналы связанных вложений.\n"
            ."manifest.json — перечень файлов и контрольные суммы SHA-256.\n\n"
            ."Медицинские записи намеренно не включены в переносимый архив.\n"
            ."Архив содержит личные данные. Храните и передавайте его безопасно.\n";
    }
}
