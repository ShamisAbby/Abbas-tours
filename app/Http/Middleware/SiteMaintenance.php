<?php

namespace App\Http\Middleware;

use App\Services\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Maintenance mode switched on in Admin → System. Visitors and search engines receive
 * HTTP 503 with Retry-After (so rankings are not affected); logged-in admins still see the site.
 */
class SiteMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*', 'up') || Settings::get('maintenance_mode') !== '1' || admin()) {
            return $next($request);
        }

        return response()->view('site.maintenance', ['message' => Settings::get('maintenance_message')], 503)
            ->header('Retry-After', '3600');
    }
}
