<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('admin.can:bookings'). Also signs out deactivated accounts. */
class AdminPermission
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $admin = admin();
        if ($admin && ! $admin->is_active) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();

            return redirect()->route('admin.login')->with('error', 'Your account is deactivated.');
        }
        if ($permission && ! $admin?->hasPermission($permission)) {
            abort(403, 'You do not have permission to access this area.');
        }

        return $next($request);
    }
}
