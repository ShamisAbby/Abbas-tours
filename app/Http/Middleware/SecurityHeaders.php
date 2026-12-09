<?php

namespace App\Http\Middleware;

use App\Services\Seo;
use App\Services\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Fresh per-request state (matters for long-running workers and the test suite).
        app()->forgetInstance(Seo::class);
        Settings::resetRequestCache();

        if (config('site.force_https') && ! $request->isSecure() && ! app()->runningUnitTests()) {
            return redirect()->to('https://'.$request->getHttpHost().$request->getRequestUri(), 301);
        }

        $response = $next($request);
        $h = $response->headers;
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), interest-cohort=()');
        $h->set('Content-Security-Policy', "default-src 'self'; img-src 'self' data: blob: https:; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; font-src 'self' data:; frame-src 'self' https://www.google.com https://maps.google.com https://www.youtube-nocookie.com; connect-src 'self'; form-action 'self' https://wa.me; base-uri 'self'; frame-ancestors 'self'");
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if ($request->is('admin', 'admin/*', 'buchen', 'buchen/*', 'buchung/*')) {
            $h->set('Cache-Control', 'no-store, private');
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
