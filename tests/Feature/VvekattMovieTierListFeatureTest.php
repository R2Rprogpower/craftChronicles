<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\MovieTierList\Models\MovieTierList;
use App\Modules\MovieTierList\Models\VvekattMovieEditor;
use App\Modules\MovieTierList\Services\VvekattMovieTierListEditorAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VvekattMovieTierListFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_starts_with_the_standard_tiers_and_no_movies(): void
    {
        $this->get('/vvekatt-movies')
            ->assertOk()
            ->assertSee('Великое кино', false)
            ->assertSee('Провал', false)
            ->assertSee('Фильмов: ${movies.length}', false)
            ->assertSee('const CAN_EDIT=false', false)
            ->assertSee('Редактировать', false)
            ->assertSee('Логин', false)
            ->assertSee('vvekatt-movies', false)
            ->assertDontSee('Крёстный отец', false);

        $tierList = MovieTierList::query()->where('slug', 'vvekatt-movies')->firstOrFail();

        $this->assertCount(6, $tierList->payload['tiers']);
        $this->assertSame([], $tierList->payload['movies']);
    }

    public function test_first_browser_claims_editor_access_once_and_is_remembered(): void
    {
        $claim = $this->postJson('/vvekatt-movies/editor/claim', [
            'login' => 'random-owner',
            'password' => 'random-secret-2026',
        ]);

        $claim->assertOk()
            ->assertCookie(VvekattMovieTierListEditorAccess::COOKIE)
            ->assertJsonPath('message', 'Доступ сохранён в этом браузере.');

        $editor = VvekattMovieEditor::query()->firstOrFail();
        $this->assertTrue(Hash::check('random-owner', $editor->login_hash));
        $this->assertTrue(Hash::check('random-secret-2026', $editor->password_hash));
        $this->assertNotSame('random-secret-2026', $editor->password_hash);

        $token = $claim->getCookie(VvekattMovieTierListEditorAccess::COOKIE)?->getValue();
        $this->assertNotNull($token);

        $this->withCookie(VvekattMovieTierListEditorAccess::COOKIE, $token)
            ->get('/vvekatt-movies')
            ->assertOk()
            ->assertSee('const CAN_EDIT=true', false)
            ->assertSee('+ Добавить фильм', false);

        $this->flushSession();
        $this->defaultCookies = [];

        $this->postJson('/vvekatt-movies/editor/claim', [
            'login' => 'someone-else',
            'password' => 'another-secret-2026',
        ])->assertConflict();
    }

    public function test_only_claiming_browser_can_update_the_separate_list(): void
    {
        $claim = $this->postJson('/vvekatt-movies/editor/claim', [
            'login' => 'random-owner',
            'password' => 'random-secret-2026',
        ]);
        $token = $claim->getCookie(VvekattMovieTierListEditorAccess::COOKIE)?->getValue();
        $this->assertNotNull($token);

        $this->get('/movies-tier-list')
            ->assertOk();

        $this->putJson('/vvekatt-movies', $this->payload())
            ->assertForbidden();

        $this->withCookie(VvekattMovieTierListEditorAccess::COOKIE, $token)
            ->putJson('/vvekatt-movies', $this->payload())
            ->assertOk()
            ->assertJsonPath('revision', 2);

        $this->assertSame(1, MovieTierList::query()->where('slug', 'movies')->value('revision'));
        $this->assertSame(2, MovieTierList::query()->where('slug', 'vvekatt-movies')->value('revision'));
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
            'movies' => [],
        ];
    }
}
