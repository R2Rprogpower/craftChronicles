<?php

declare(strict_types=1);

namespace App\Modules\HomeDelikates\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHomeDelikatesAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('home_delikates_admin_authenticated') !== true) {
            return redirect()->guest(route('home-delikates.admin.login'));
        }

        if (! in_array($request->session()->get('home_delikates_admin_role'), ['owner', 'manager'], true)) {
            $request->session()->put('home_delikates_admin_role', 'owner');
            $request->session()->put('home_delikates_admin_username', (string) config('home-delikates.admin_username'));
        }

        return $next($request);
    }
}
