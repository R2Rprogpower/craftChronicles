<?php

declare(strict_types=1);

namespace App\Modules\Goals2027\Services;

use App\Modules\Goals2027\Models\GoalBoard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;
use ZipArchive;

class GoalBoardArchiveService
{
    private const MANIFEST = 'goals-2027.json';

    private const MAX_UNCOMPRESSED_BYTES = 536_870_912;

    public function build(GoalBoard $board): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('ZIP support is unavailable.');
        }

        $temporaryPath = tempnam(storage_path('app'), 'goals-2027-');
        if ($temporaryPath === false) {
            throw new RuntimeException('Unable to create a temporary archive.');
        }

        $zip = new ZipArchive;
        if ($zip->open($temporaryPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to open the goal archive.');
        }

        $payload = $board->payload;
        foreach ($payload['goals'] ?? [] as $goalIndex => $goal) {
            $coverStoragePath = $this->storagePathFromUrl((string) ($goal['cover_url'] ?? ''));
            if ($coverStoragePath !== null && Storage::disk('public')->exists($coverStoragePath)) {
                $coverArchivePath = 'covers/'.Str::uuid().'-'.basename($coverStoragePath);
                if (! $zip->addFile(Storage::disk('public')->path($coverStoragePath), $coverArchivePath)) {
                    $zip->close();
                    throw new RuntimeException('Unable to add a goal cover to the archive.');
                }
                $payload['goals'][$goalIndex]['cover_archive_path'] = $coverArchivePath;
            }

            foreach ($goal['attachments'] ?? [] as $attachmentIndex => $attachment) {
                $storagePath = $this->storagePathFromUrl((string) ($attachment['url'] ?? ''));
                if ($storagePath === null || ! Storage::disk('public')->exists($storagePath)) {
                    continue;
                }

                $archivePath = 'files/'.Str::uuid().'-'.basename($storagePath);
                $absolutePath = Storage::disk('public')->path($storagePath);
                if (! $zip->addFile($absolutePath, $archivePath)) {
                    $zip->close();
                    throw new RuntimeException('Unable to add a goal attachment to the archive.');
                }

                $payload['goals'][$goalIndex]['attachments'][$attachmentIndex]['archive_path'] = $archivePath;
            }
        }

        $manifest = [
            'format' => 'craft-chronicles-goals',
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'payload' => $payload,
        ];
        $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        if (! $zip->addFromString(self::MANIFEST, $json) || ! $zip->close()) {
            throw new RuntimeException('Unable to finish the goal archive.');
        }

        return $temporaryPath;
    }

    /** @return array<string, mixed> */
    public function read(UploadedFile $file): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('ZIP support is unavailable.');
        }

        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath()) !== true) {
            throw new RuntimeException('The uploaded file is not a valid ZIP archive.');
        }

        try {
            $totalBytes = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $stat = $zip->statIndex($index);
                if (! is_array($stat)) {
                    throw new RuntimeException('Unable to inspect the ZIP archive.');
                }

                $name = $stat['name'];
                $totalBytes += $stat['size'];
                if ($totalBytes > self::MAX_UNCOMPRESSED_BYTES || str_contains($name, '../') || str_starts_with($name, '/')) {
                    throw new RuntimeException('The ZIP archive is unsafe or too large.');
                }
            }

            $json = $zip->getFromName(self::MANIFEST);
            if (! is_string($json)) {
                throw new RuntimeException('The ZIP archive does not contain goals-2027.json.');
            }

            try {
                $manifest = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new RuntimeException('The goal archive contains invalid JSON.', 0, $exception);
            }
            if (! is_array($manifest) || ($manifest['format'] ?? null) !== 'craft-chronicles-goals' || ($manifest['version'] ?? null) !== 1 || ! is_array($manifest['payload'] ?? null)) {
                throw new RuntimeException('Unsupported goal archive format.');
            }

            $payload = $manifest['payload'];
            foreach ($payload['goals'] ?? [] as $goalIndex => $goal) {
                $coverArchivePath = $goal['cover_archive_path'] ?? null;
                unset($payload['goals'][$goalIndex]['cover_archive_path']);
                if (is_string($coverArchivePath) && str_starts_with($coverArchivePath, 'covers/')) {
                    $payload['goals'][$goalIndex]['cover_url'] = $this->restoreFile($zip, $coverArchivePath);
                }

                foreach ($goal['attachments'] ?? [] as $attachmentIndex => $attachment) {
                    $archivePath = $attachment['archive_path'] ?? null;
                    unset($payload['goals'][$goalIndex]['attachments'][$attachmentIndex]['archive_path']);

                    if (! is_string($archivePath) || ! str_starts_with($archivePath, 'files/')) {
                        continue;
                    }

                    $payload['goals'][$goalIndex]['attachments'][$attachmentIndex]['url'] = $this->restoreFile($zip, $archivePath);
                }
            }

            return $payload;
        } finally {
            $zip->close();
        }
    }

    private function storagePathFromUrl(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path)) {
            return null;
        }

        $prefix = '/storage/';
        if (! str_starts_with($path, $prefix)) {
            return null;
        }

        $storagePath = ltrim(substr($path, strlen($prefix)), '/');

        return str_starts_with($storagePath, 'goals-2027/') ? $storagePath : null;
    }

    private function restoreFile(ZipArchive $zip, string $archivePath): string
    {
        $stream = $zip->getStream($archivePath);
        if ($stream === false) {
            throw new RuntimeException('A referenced file is missing from the ZIP archive.');
        }

        $extension = pathinfo($archivePath, PATHINFO_EXTENSION);
        $storagePath = 'goals-2027/'.Str::uuid().($extension !== '' ? '.'.$extension : '');
        try {
            if (! Storage::disk('public')->writeStream($storagePath, $stream)) {
                throw new RuntimeException('Unable to restore a goal file.');
            }
        } finally {
            fclose($stream);
        }

        return asset('storage/'.$storagePath);
    }
}
