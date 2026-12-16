<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\MovieTierList\Models\MovieTierList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VvekattMovieTierListFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_starts_with_the_standard_tiers_and_no_movies(): void
    {
        config(['movie-tier-list.editor_ips' => ['198.51.100.25']]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->get('/vvekatt-movies')
            ->assertOk()
            ->assertSee('Великое кино', false)
            ->assertSee('Провал', false)
            ->assertSee('Фильмов: ${movies.length}', false)
            ->assertSee('const CAN_EDIT=true', false)
            ->assertSee('vvekatt-movies', false)
            ->assertDontSee('Крёстный отец', false);

        $tierList = MovieTierList::query()->where('slug', 'vvekatt-movies')->firstOrFail();

        $this->assertCount(6, $tierList->payload['tiers']);
        $this->assertSame([], $tierList->payload['movies']);
    }

    public function test_new_page_is_stored_separately_from_the_original(): void
    {
        config(['movie-tier-list.editor_ips' => ['198.51.100.25']]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->get('/movies-tier-list')
            ->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->putJson('/vvekatt-movies', [
                'revision' => 1,
                'tiers' => [[
                    'id' => 'S',
                    'label' => 'S',
                    'caption' => 'Великое кино',
                    'color' => '#ff7f7f',
                    'position' => 0,
                ]],
                'movies' => [],
            ])
            ->assertOk()
            ->assertJsonPath('revision', 2);

        $this->assertSame(1, MovieTierList::query()->where('slug', 'movies')->value('revision'));
        $this->assertSame(2, MovieTierList::query()->where('slug', 'vvekatt-movies')->value('revision'));
    }
}
