<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\FamilyChronicles\Services\FamilyWorkspaceAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WebAuthController extends Controller
{
    private const DEMO_EMAIL_DOMAIN = 'demo.craftchronicles.invalid';

    public function register(Request $request, FamilyWorkspaceAccess $workspaceAccess): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user = User::query()->create($validated);
        $workspaceAccess->ensurePersonalWorkspace($user);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('family-chronicles.index'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials)) {
            return back()->withErrors([
                'email' => 'Invalid credentials.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function startDemo(Request $request, FamilyWorkspaceAccess $workspaceAccess): RedirectResponse
    {
        abort_unless((bool) config('family-chronicles.demo_accounts_enabled'), 404);

        $this->purgeExpiredDemoAccounts();

        abort_if(
            User::query()->where('email', 'like', '%@'.self::DEMO_EMAIL_DOMAIN)->count() >= 250,
            503,
            'Сейчас создано слишком много тестовых аккаунтов. Попробуйте позже.',
        );

        $user = DB::transaction(function () use ($workspaceAccess): User {
            $label = Str::upper(Str::random(6));
            $user = User::query()->create([
                'name' => "Тестировщик {$label}",
                'email' => 'tester-'.Str::lower(Str::random(16)).'@'.self::DEMO_EMAIL_DOMAIN,
                'password' => Str::random(64),
            ]);

            $workspaceAccess->ensurePersonalWorkspace($user);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->intended(route('family-chronicles.index'))
            ->with('status', 'Временный тестовый аккаунт создан. Используйте только вымышленные данные.');
    }

    private function purgeExpiredDemoAccounts(): void
    {
        User::query()
            ->where('email', 'like', '%@'.self::DEMO_EMAIL_DOMAIN)
            ->where('created_at', '<=', now()->subDays(7))
            ->eachById(function (User $user): void {
                Storage::disk('local')->deleteDirectory("family-chronicles/{$user->id}");
                Storage::disk('local')->deleteDirectory("family-chronicles/uploads/{$user->id}");
                $user->delete();
            });
    }
}
