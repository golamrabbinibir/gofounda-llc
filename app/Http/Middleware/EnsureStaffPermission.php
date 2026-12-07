<?php

namespace App\Http\Middleware;

use App\Support\Permissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Admins pass. Staff pass only on pages their permissions cover. */
class EnsureStaffPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->isAdmin()) {
            return $next($request);
        }

        $key = Permissions::forRoute($request->route()?->getName());
        abort_unless($user && $key && $user->hasPermission($key), 403, 'You do not have access to this page.');

        return $next($request);
    }
}
