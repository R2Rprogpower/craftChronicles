<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\MovieTierList\Models\MovieTierList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovieTierListFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_configured_production_owner_address_has_editor_access(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '188.163.114.197'])
            ->get('/movies-tier-list')
            ->assertOk()
            ->assertSee('Режим редактора', false)
            ->assertSee('+ Добавить фильм', false);
    }

    public function test_everyone_can_view_the_movie_tier_list_in_read_only_mode(): void
    {
        config(['movie-tier-list.editor_ips' => ['203.0.113.8']]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->get('/movies-tier-list')
            ->assertOk()
            ->assertSee('Кино — (гуз)личный tier list', false)
            ->assertSee('Только просмотр', false)
            ->assertSee('Случайный фильм', false)
            ->assertSee("movie.tier==='unranked'||!tiers.some", false)
            ->assertSee('movies.filter(isUnrankedMovie)', false)
            ->assertSee('data-can-edit="false"', false)
            ->assertSee('198.51.100.25', false)
            ->assertDontSee('+ Добавить фильм', false)
            ->assertDontSee('Крёстный отец', false);
    }

    public function test_editor_ip_sees_editing_controls(): void
    {
        config(['movie-tier-list.editor_ips' => ['198.51.100.25']]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->get('/movies-tier-list')
            ->assertOk()
            ->assertSee('Режим редактора', false)
            ->assertSee('data-can-edit="true"', false)
            ->assertSee('+ Добавить фильм', false)
            ->assertSee('+ Добавить тир', false)
            ->assertSee('Ссылка 2 (необязательно)', false)
            ->assertSee('Редактировать фильм', false)
            ->assertSee('Редактировать тир', false)
            ->assertSee('id="detailModal"', false)
            ->assertSee('Удалить тир?', false);
    }

    public function test_hashed_editor_ip_can_edit_without_exposing_the_address_in_config(): void
    {
        config([
            'movie-tier-list.editor_ips' => [],
            'movie-tier-list.editor_ip_hashes' => [hash('sha256', '198.51.100.25')],
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->get('/movies-tier-list')
            ->assertOk()
            ->assertSee('Режим редактора', false);
    }

    public function test_ipv4_mapped_ipv6_address_matches_the_owner_ipv4_hash(): void
    {
        config([
            'movie-tier-list.editor_ips' => [],
            'movie-tier-list.editor_ip_hashes' => [hash('sha256', '198.51.100.25')],
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '::ffff:198.51.100.25'])
            ->get('/movies-tier-list')
            ->assertOk()
            ->assertSee('Режим редактора', false);
    }

    public function test_owner_ip_from_the_trusted_proxy_chain_is_recognized(): void
    {
        config([
            'movie-tier-list.editor_ips' => [],
            'movie-tier-list.editor_ip_hashes' => [hash('sha256', '198.51.100.25')],
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeader('X-Forwarded-For', '198.51.100.25')
            ->get('/movies-tier-list')
            ->assertOk()
            ->assertSee('Режим редактора', false);
    }

    public function test_non_editor_ip_cannot_write_even_with_a_forged_request(): void
    {
        config(['movie-tier-list.editor_ips' => ['203.0.113.8']]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->putJson('/movies-tier-list', $this->payload())
            ->assertForbidden();
    }

    public function test_empty_allowlist_denies_all_writes(): void
    {
        config([
            'movie-tier-list.editor_ips' => [],
            'movie-tier-list.editor_ip_hashes' => [],
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->putJson('/movies-tier-list', $this->payload())
            ->assertForbidden();
    }

    public function test_editor_can_save_a_shared_rating(): void
    {
        config(['movie-tier-list.editor_ips' => ['198.51.100.0/24']]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->putJson('/movies-tier-list', $this->payload());

        $response->assertOk()
            ->assertJsonPath('revision', 2)
            ->assertJsonPath('message', 'Сохранено');

        $tierList = MovieTierList::query()->where('slug', 'movies')->firstOrFail();

        $this->assertSame('S', $tierList->payload['movies'][0]['tier']);
        $this->assertSame('https://example.com/movie', $tierList->payload['movies'][0]['links'][0]);
        $this->assertSame('S', $tierList->payload['tiers'][0]['id']);
        $this->assertSame(2, $tierList->revision);
    }

    public function test_movie_cannot_reference_a_missing_tier_or_have_more_than_two_links(): void
    {
        config(['movie-tier-list.editor_ips' => ['198.51.100.25']]);
        $payload = $this->payload();
        $payload['movies'][0]['tier'] = 'missing';
        $payload['movies'][0]['links'] = [
            'https://example.com/1',
            'https://example.com/2',
            'https://example.com/3',
        ];

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->putJson('/movies-tier-list', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['movies.0.tier', 'movies.0.links']);
    }

    public function test_stale_revision_is_rejected(): void
    {
        config(['movie-tier-list.editor_ips' => ['198.51.100.25']]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->putJson('/movies-tier-list', $this->payload())
            ->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->putJson('/movies-tier-list', $this->payload())
            ->assertConflict();
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return [
            'revision' => 1,
            'tiers' => [[
                'id' => 'S',
                'label' => 'S',
                'caption' => 'Великое кино',
                'color' => '#ff7f7f',
                'position' => 0,
            ]],
            'movies' => [[
                'id' => 'the-godfather',
                'title' => 'Крёстный отец',
                'year' => 1972,
                'genre' => 'Драма',
                'poster_url' => null,
                'links' => ['https://example.com/movie'],
                'tier' => 'S',
                'position' => 0,
            ]],
        ];
    }
}
