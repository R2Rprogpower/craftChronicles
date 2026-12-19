<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Goals2027\Models\GoalBoard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;
use ZipArchive;

class Goals2027FeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_everyone_can_view_but_only_owner_sees_editing_controls(): void
    {
        config(['movie-tier-list.editor_ips' => ['198.51.100.25'], 'movie-tier-list.editor_ip_hashes' => []]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get('/goals-2027')
            ->assertOk()
            ->assertSee('Карта целей 2027', false)
            ->assertSee('id="tabs"', false)
            ->assertDontSee('＋ Добавить цель', false);

        $this->assertSame(
            'Личная жизнь',
            GoalBoard::query()->where('slug', 'goals-2027')->firstOrFail()->payload['categories'][0]['name'],
        );

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->get('/goals-2027')
            ->assertOk()
            ->assertSee('Режим владельца', false)
            ->assertSee('＋ Добавить цель', false)
            ->assertSee('Экспорт для агента', false);
    }

    public function test_only_owner_can_save_goals(): void
    {
        config(['movie-tier-list.editor_ips' => ['198.51.100.25'], 'movie-tier-list.editor_ip_hashes' => []]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->putJson('/goals-2027', $this->payload())
            ->assertForbidden();

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->putJson('/goals-2027', $this->payload())
            ->assertOk()
            ->assertJsonPath('revision', 2);

        $board = GoalBoard::query()->where('slug', 'goals-2027')->firstOrFail();
        $this->assertSame('Написать исследование', $board->payload['goals'][0]['title']);
    }

    public function test_owner_can_upload_media(): void
    {
        Storage::fake('public');
        config(['movie-tier-list.editor_ips' => ['198.51.100.25'], 'movie-tier-list.editor_ip_hashes' => []]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->post('/goals-2027/attachments', [
                'file' => UploadedFile::fake()->create('idea.jpg', 12, 'image/jpeg'),
            ]);

        $response->assertCreated()
            ->assertJsonPath('attachment.name', 'idea.jpg')
            ->assertJsonPath('attachment.type', 'image');
    }

    public function test_owner_can_export_and_import_a_self_contained_archive(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('The ZIP extension is unavailable.');
        }

        Storage::fake('public');
        Storage::disk('public')->put('goals-2027/idea.txt', 'portable attachment');
        config(['movie-tier-list.editor_ips' => ['198.51.100.25'], 'movie-tier-list.editor_ip_hashes' => []]);

        $payload = $this->payload();
        $payload['goals'][0]['attachments'] = [[
            'name' => 'idea.txt',
            'url' => 'http://localhost/storage/goals-2027/idea.txt',
            'type' => 'file',
        ]];

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->putJson('/goals-2027', $payload)
            ->assertOk();

        $export = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->get('/goals-2027/export')
            ->assertOk()
            ->assertDownload('goals-2027.zip');

        $this->assertInstanceOf(BinaryFileResponse::class, $export->baseResponse);
        /** @var BinaryFileResponse $binaryResponse */
        $binaryResponse = $export->baseResponse;
        $archivePath = $binaryResponse->getFile()->getPathname();
        $copyPath = tempnam(sys_get_temp_dir(), 'goals-import-');
        $this->assertNotFalse($copyPath);
        copy($archivePath, $copyPath);

        GoalBoard::query()->where('slug', 'goals-2027')->update([
            'payload' => ['categories' => [], 'goals' => []],
            'revision' => 3,
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->post('/goals-2027/import', [
                'archive' => new UploadedFile($copyPath, 'goals-2027.zip', 'application/zip', null, true),
            ])
            ->assertOk()
            ->assertJsonPath('payload.goals.0.title', 'Написать исследование')
            ->assertJsonPath('payload.goals.0.attachments.0.name', 'idea.txt');
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return [
            'revision' => 1,
            'categories' => [[
                'id' => 'science',
                'name' => 'Наука',
                'color' => '#58a6ff',
            ]],
            'goals' => [[
                'id' => 'goal-1',
                'category_id' => 'science',
                'title' => 'Написать исследование',
                'description' => 'Собрать результаты.',
                'type' => 'long',
                'status' => 'active',
                'progress' => 20,
                'deadline' => '2027-12-01',
                'cover_url' => null,
                'links' => ['https://example.com/research'],
                'comments' => ['Начать с обзора литературы'],
                'steps' => [[
                    'id' => 'step-1',
                    'title' => 'Составить план',
                    'done' => false,
                ]],
                'attachments' => [],
            ]],
        ];
    }
}
