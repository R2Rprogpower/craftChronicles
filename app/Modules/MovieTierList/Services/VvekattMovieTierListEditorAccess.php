<?php

declare(strict_types=1);

namespace App\Modules\MovieTierList\Services;

use App\Modules\MovieTierList\Models\VvekattMovieEditor;
use Illuminate\Cookie\CookieJar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class VvekattMovieTierListEditorAccess
{
    public const COOKIE = 'vvekatt_movies_editor';

    public function isClaimed(): bool
    {
        return VvekattMovieEditor::query()->exists();
    }

    public function canEdit(Request $request): bool
    {
        $token = $request->cookie(self::COOKIE);

        if (! is_string($token) || $token === '') {
            return false;
        }

        $editor = VvekattMovieEditor::query()->first();

        return $editor !== null && hash_equals($editor->token_hash, hash('sha256', $token));
    }

    public function register(string $login, string $password): ?string
    {
        $token = Str::random(80);
        $editor = VvekattMovieEditor::query()->firstOrCreate(
            ['singleton_key' => 1],
            [
                'login_hash' => Hash::make($login),
                'password_hash' => Hash::make($password),
                'token_hash' => hash('sha256', $token),
            ],
        );

        return $editor->wasRecentlyCreated ? $token : null;
    }

    public function login(string $login, string $password): ?string
    {
        $editor = VvekattMovieEditor::query()->first();

        if ($editor === null
            || ! Hash::check($login, $editor->login_hash)
            || ! Hash::check($password, $editor->password_hash)) {
            return null;
        }

        $token = Str::random(80);
        $editor->update(['token_hash' => hash('sha256', $token)]);

        return $token;
    }

    public function cookie(string $token): Cookie
    {
        return app(CookieJar::class)->make(
            self::COOKIE,
            $token,
            60 * 24 * 400,
            '/',
            null,
            true,
            true,
            false,
            Cookie::SAMESITE_STRICT,
        );
    }

    public function reset(): void
    {
        VvekattMovieEditor::query()->delete();
    }

    public function forgetCookie(): Cookie
    {
        return app(CookieJar::class)->forget(self::COOKIE, '/');
    }
}
