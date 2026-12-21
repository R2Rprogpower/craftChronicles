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
        $user = $request->user();

        abort_unless(
            $user !== null && $user->hasAnyRole(['super-admin', 'admin']),
            Response::HTTP_FORBIDDEN,
            'Цей розділ доступний лише адміністратору.'
        );

        return $next($request);
    }
}
