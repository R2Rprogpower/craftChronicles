<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Goals2027\Models\GoalBoard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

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
            ->assertSee('Личная жизнь', false)
            ->assertDontSee('＋ Добавить цель', false);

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
                'file' => UploadedFile::fake()->image('idea.jpg'),
            ]);

        $response->assertCreated()
            ->assertJsonPath('attachment.name', 'idea.jpg')
            ->assertJsonPath('attachment.type', 'image');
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
