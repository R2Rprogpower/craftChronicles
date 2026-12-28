<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminAuthController extends Controller
{
    private const SESSION_KEY = 'home_delikates_admin_authenticated';

    private const ROLE_KEY = 'home_delikates_admin_role';

    private const USERNAME_KEY = 'home_delikates_admin_username';

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->session()->get(self::SESSION_KEY) === true) {
            return redirect()->route('home-delikates.admin.index');
        }

        return view('home-delikates.admin-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $validOwnerUsername = hash_equals(
            (string) config('home-delikates.admin_username'),
            $credentials['username']
        );
        $validOwnerPassword = hash_equals(
            (string) config('home-delikates.admin_password_hash'),
            hash('sha256', $credentials['password'])
        );
        $managerUsername = (string) config('home-delikates.manager_username');
        $managerHash = (string) config('home-delikates.manager_password_hash');
        $validManager = $managerUsername !== '' && $managerHash !== ''
            && hash_equals($managerUsername, $credentials['username'])
            && hash_equals($managerHash, hash('sha256', $credentials['password']));

        if ((! $validOwnerUsername || ! $validOwnerPassword) && ! $validManager) {
            return back()
                ->withErrors(['username' => 'Невірний логін або пароль.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, true);
        $request->session()->put(self::ROLE_KEY, $validManager ? 'manager' : 'owner');
        $request->session()->put(self::USERNAME_KEY, $credentials['username']);

        return redirect()->intended(route('home-delikates.admin.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget([self::SESSION_KEY, self::ROLE_KEY, self::USERNAME_KEY]);
        $request->session()->regenerateToken();

        return redirect()->route('home-delikates.admin.login');
    }
}
