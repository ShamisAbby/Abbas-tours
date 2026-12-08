<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\Store;

/**
 * Cookie-free browsing: a real session (and its cookie) is only started where it is needed —
 * forms, the booking flow, the admin area, or when the visitor already has a session.
 * Every other public page gets a throw-away in-memory session that is never stored and
 * never sets a cookie.
 */
class LazyStartSession extends StartSession
{
    public function handle($request, Closure $next)
    {
        if ($this->needsSession($request)) {
            return parent::handle($request, $next);
        }

        $session = new Store((string) config('session.cookie'), new ArraySessionHandler((int) config('session.lifetime')));
        $session->start();
        $request->setLaravelSession($session);

        return $next($request);
    }

    protected function needsSession(Request $request): bool
    {
        // The analytics beacon never needs (or creates) a session.
        if ($request->routeIs('beacon')) {
            return false;
        }
        if (! $request->isMethodSafe() || $request->cookies->has((string) config('session.cookie'))) {
            return true;
        }
        if ($request->is('admin', 'admin/*')) {
            return true;
        }
        $route = $request->route();

        return $route !== null && $route->named(config('site.session_routes', []));
    }
}
