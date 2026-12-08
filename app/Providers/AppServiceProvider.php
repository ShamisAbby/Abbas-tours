<?php

namespace App\Providers;

use App\Services\Seo;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // SEO metadata collected while handling one request.
        $this->app->scoped(Seo::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('site.partials.pagination');

        // Rate-limit keys use a keyed hash, so raw IP addresses are never written to the cache.
        $key = fn (Request $r, string $suffix = '') => hash_hmac('sha256', $r->ip().$suffix, (string) config('app.key'));
        $tooMany = fn (string $de, string $en) => function (Request $r, array $headers) use ($de, $en) {
            $msg = $r->is('admin/*') ? $en : $de;

            return $r->expectsJson()
                ? response()->json(['message' => $msg], 429, $headers)
                : back()->withInput($r->except(['password', '_token']))->with('error', $msg);
        };
        $deMsg = 'Zu viele Anfragen in kurzer Zeit. Bitte versuchen Sie es in einigen Minuten erneut.';

        RateLimiter::for('public-forms', fn (Request $r) => [
            Limit::perMinutes(10, 5)->by('f10|'.$key($r))->response($tooMany($deMsg, '')),
            Limit::perDay(30)->by('fd|'.$key($r))->response($tooMany($deMsg, '')),
        ]);
        RateLimiter::for('bookings', fn (Request $r) => [
            Limit::perMinutes(10, 5)->by('b10|'.$key($r))->response($tooMany($deMsg, '')),
            Limit::perDay(20)->by('bd|'.$key($r))->response($tooMany($deMsg, '')),
        ]);
        RateLimiter::for('status-lookup', fn (Request $r) => Limit::perMinutes(10, 10)->by('s|'.$key($r))->response($tooMany($deMsg, '')));
        RateLimiter::for('beacon', fn (Request $r) => Limit::perMinute(120)->by('a|'.$key($r)));
        RateLimiter::for('admin-login', fn (Request $r) => [
            Limit::perMinutes(15, 5)->by('l|'.$key($r, '|'.mb_strtolower((string) $r->input('email'))))->response($tooMany('', 'Too many attempts. Please wait 15 minutes and try again.')),
            Limit::perHour(30)->by('lh|'.$key($r))->response($tooMany('', 'Too many attempts. Please wait and try again later.')),
        ]);
    }
}
