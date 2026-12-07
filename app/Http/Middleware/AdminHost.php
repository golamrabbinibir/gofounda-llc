<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Optional split of one install across two addresses:
 *   gofounda.com        -> public site + client area
 *   work.gofounda.com  -> admin / staff panel only
 * Active only when ADMIN_DOMAIN is set in .env (leave it empty on localhost).
 */
class AdminHost
{
    private const ADMIN_HOST_PATHS = [
        'admin', 'admin/*', 'login', 'logout', 'login/*', 'forgot-password', 'reset-password/*',
        'email/*', 'verify-email', 'verify-email/*', 'two-factor*', 'up', 'build/*', 'storage/*', 'notifications*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $adminHost = strtolower(trim((string) config('app.admin_domain')));
        if ($adminHost === '') {
            return $next($request);
        }

        $host = strtolower($request->getHost());

        if ($host === $adminHost) {
            if ($request->path() === '/') {
                return redirect('/admin');
            }
            if (! $request->is(...self::ADMIN_HOST_PATHS)) {
                return redirect()->away(rtrim((string) config('app.url'), '/').$request->getRequestUri());
            }
            return $next($request);
        }

        // Main domain: the admin panel lives on the admin address only.
        if ($request->is('admin', 'admin/*')) {
            return redirect()->away('https://'.$adminHost.$request->getRequestUri());
        }
        if ($request->is('login') && $request->boolean('admin')) {
            return redirect()->away('https://'.$adminHost.'/admin');
        }

        return $next($request);
    }
}
