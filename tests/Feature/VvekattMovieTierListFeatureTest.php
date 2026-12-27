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
            ->assertSee('Тир-лист фильмов', false)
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

    public function test_editor_account_can_be_registered_and_is_remembered(): void
    {
        $register = $this->postJson('/vvekatt-movies/editor/register', [
            'login' => 'editor_random_owner',
            'password' => 'Strong!Random!Secret!2026',
        ]);

        $register->assertOk()
            ->assertCookie(VvekattMovieTierListEditorAccess::COOKIE)
            ->assertJsonPath('message', 'Учётная запись создана.');

        $editor = VvekattMovieEditor::query()->firstOrFail();
        $this->assertTrue(Hash::check('editor_random_owner', $editor->login_hash));
        $this->assertTrue(Hash::check('Strong!Random!Secret!2026', $editor->password_hash));
        $this->assertNotSame('Strong!Random!Secret!2026', $editor->password_hash);

        $token = $register->getCookie(VvekattMovieTierListEditorAccess::COOKIE)?->getValue();
        $this->assertNotNull($token);

        $this->withCookie(VvekattMovieTierListEditorAccess::COOKIE, $token)
            ->get('/vvekatt-movies')
            ->assertOk()
            ->assertCookie(VvekattMovieTierListEditorAccess::COOKIE)
            ->assertSee('const CAN_EDIT=true', false)
            ->assertSee('+ Добавить фильм', false);

        $this->postJson('/vvekatt-movies/editor/register', [
            'login' => 'another_editor_owner',
            'password' => 'Another!Strong!Secret!2026',
        ])->assertConflict();
    }

    public function test_editor_can_log_in_again_from_another_browser(): void
    {
        $register = $this->registerEditor();
        $oldToken = $register->getCookie(VvekattMovieTierListEditorAccess::COOKIE)?->getValue();
        $this->assertNotNull($oldToken);

        $this->postJson('/vvekatt-movies/editor/login', [
            'login' => 'editor_random_owner',
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Неверный логин или пароль.');

        $login = $this->postJson('/vvekatt-movies/editor/login', [
            'login' => 'editor_random_owner',
            'password' => 'Strong!Random!Secret!2026',
        ])->assertOk()
            ->assertCookie(VvekattMovieTierListEditorAccess::COOKIE)
            ->assertJsonPath('message', 'Вход выполнен.');

        $newToken = $login->getCookie(VvekattMovieTierListEditorAccess::COOKIE)?->getValue();
        $this->assertNotNull($newToken);
        $this->assertNotSame($oldToken, $newToken);

        $this->withCookie(VvekattMovieTierListEditorAccess::COOKIE, $newToken)
            ->get('/vvekatt-movies')
            ->assertOk()
            ->assertSee('const CAN_EDIT=true', false);
    }

    public function test_only_claiming_browser_can_update_the_separate_list(): void
    {
        $register = $this->registerEditor();
        $token = $register->getCookie(VvekattMovieTierListEditorAccess::COOKIE)?->getValue();
        $this->assertNotNull($token);

        $this->get('/movies-tier-list')
            ->assertOk();

        $this->putJson('/vvekatt-movies', $this->payload())
            ->assertForbidden();

        $this->withCookie(VvekattMovieTierListEditorAccess::COOKIE, $token)
            ->withCredentials()
            ->putJson('/vvekatt-movies', $this->payload())
            ->assertOk()
            ->assertJsonPath('revision', 2);

        $this->assertSame(1, MovieTierList::query()->where('slug', 'movies')->value('revision'));
        $this->assertSame(2, MovieTierList::query()->where('slug', 'vvekatt-movies')->value('revision'));
    }

    public function test_owner_ip_can_reset_editor_and_allow_a_new_claim(): void
    {
        config(['movie-tier-list.editor_ips' => ['198.51.100.25']]);

        $this->registerEditor()->assertOk();

        $this->assertDatabaseCount('vvekatt_movie_editors', 1);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->get('/vvekatt-movies/reset-editor')
            ->assertOk()
            ->assertSee('Редактор сброшен', false)
            ->assertCookieExpired(VvekattMovieTierListEditorAccess::COOKIE);

        $this->assertDatabaseCount('vvekatt_movie_editors', 0);

        $this->postJson('/vvekatt-movies/editor/register', [
            'login' => 'new_editor_owner',
            'password' => 'New!Strong!Secret!2026',
        ])->assertOk();
    }

    public function test_other_ips_cannot_reset_the_editor(): void
    {
        config(['movie-tier-list.editor_ips' => ['198.51.100.25']]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.8'])
            ->get('/vvekatt-movies/reset-editor')
            ->assertForbidden();
    }

    public function test_editor_can_log_out_without_deleting_the_account(): void
    {
        $register = $this->registerEditor();
        $token = $register->getCookie(VvekattMovieTierListEditorAccess::COOKIE)?->getValue();
        $this->assertNotNull($token);

        $this->withCookie(VvekattMovieTierListEditorAccess::COOKIE, $token)
            ->postJson('/vvekatt-movies/editor/logout')
            ->assertOk()
            ->assertCookieExpired(VvekattMovieTierListEditorAccess::COOKIE);

        $this->assertDatabaseCount('vvekatt_movie_editors', 1);
    }

    private function registerEditor(): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/vvekatt-movies/editor/register', [
            'login' => 'editor_random_owner',
            'password' => 'Strong!Random!Secret!2026',
        ]);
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
