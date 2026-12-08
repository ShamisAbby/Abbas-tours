<?php

use App\Http\Middleware\AdminPermission;
use App\Http\Middleware\LazyStartSession;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SiteMaintenance;
use App\Http\Middleware\ValidateCsrf;
use App\Models\Redirect;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/admin.php', __DIR__.'/../routes/pages.php'],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(
            append: [SiteMaintenance::class],
            replace: [StartSession::class => LazyStartSession::class, ValidateCsrfToken::class => ValidateCsrf::class],
        );
        $middleware->prepend(SecurityHeaders::class);
        $middleware->alias(['admin.can' => AdminPermission::class]);
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
        // Hostinger / Cloudflare sit in front of the app: trust their forwarded HTTPS header.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Old URLs: look up Admin → SEO → Redirects before showing a 404.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->isMethod('GET') || $request->is('admin/*')) {
                return null;
            }
            try {
                $redirect = Redirect::query()->where('from_path', '/'.trim($request->path(), '/'))->first();
            } catch (Throwable) {
                return null;
            }
            if (! $redirect) {
                return null;
            }
            $redirect->increment('hits');

            return redirect()->to(link_url($redirect->to_path), (int) $redirect->status_code === 302 ? 302 : 301);
        });
        // Expired form (CSRF): friendly message instead of the bare 419 page.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }
            $isAdmin = $request->is('admin', 'admin/*');
            $msg = $isAdmin ? 'Your session expired. Please try again.' : 'Ihre Sitzung ist abgelaufen. Bitte senden Sie das Formular erneut.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $isAdmin ? $msg : 'Die Sitzung ist abgelaufen. Bitte laden Sie die Seite neu.', 'reload' => true], 419);
            }

            return back()->withInput($request->except(['_token', 'password', 'password_confirmation']))->with('error', $msg);
        });
    })->create();
