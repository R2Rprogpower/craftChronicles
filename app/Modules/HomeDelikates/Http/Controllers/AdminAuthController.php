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

        $validUsername = hash_equals(
            (string) config('home-delikates.admin_username'),
            $credentials['username']
        );
        $validPassword = hash_equals(
            (string) config('home-delikates.admin_password_hash'),
            hash('sha256', $credentials['password'])
        );

        if (! $validUsername || ! $validPassword) {
            return back()
                ->withErrors(['username' => 'Невірний логін або пароль.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, true);

        return redirect()->intended(route('home-delikates.admin.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);
        $request->session()->regenerateToken();

        return redirect()->route('home-delikates.admin.login');
    }
}
