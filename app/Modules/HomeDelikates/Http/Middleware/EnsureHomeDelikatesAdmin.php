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

        return $next($request);
    }
}
