<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Models\PasswordReset;
use App\Services\Activity;
use App\Services\Mail\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuthController extends AdminController
{
    public function loginForm(): View
    {
        return view('admin.auth.login');
    }

    public function login(Request $r): RedirectResponse
    {
        $credentials = ['email' => mb_strtolower(trim((string) $r->input('email'))), 'password' => (string) $r->input('password'), 'is_active' => true];
        if (! Auth::guard('admin')->attempt($credentials, $r->boolean('remember'))) {
            return back()->withInput($r->only('email'))->with('error', 'These credentials do not match an active account.');
        }
        $r->session()->regenerate();
        $admin = $this->me();
        $admin->forceFill(['last_login_at' => now()])->save();
        Activity::log('auth.login', 'Signed in', 'admin', $admin->id, $admin);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $r): RedirectResponse
    {
        if ($u = admin()) {
            Activity::log('auth.logout', 'Signed out', 'admin', $u->id, $u);
        }
        Auth::guard('admin')->logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'You have been signed out.');
    }

    public function forgotForm(): View
    {
        return view('admin.auth.forgot');
    }

    public function forgot(Request $r): RedirectResponse
    {
        $admin = Admin::query()->where('email', mb_strtolower(trim((string) $r->input('email'))))->where('is_active', true)->first();
        if ($admin) {
            $token = random_token(32);
            PasswordReset::query()->where('admin_id', $admin->id)->delete();
            PasswordReset::query()->create(['admin_id' => $admin->id, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addHour()]);
            Notifier::passwordReset($admin, route('admin.password.reset', $token));
        }

        // Same message either way, so the existence of an account is not revealed.
        return redirect()->route('admin.login')->with('success', 'If an account exists for that address, we have emailed a password reset link.');
    }

    private function resetRow(string $token): ?PasswordReset
    {
        return PasswordReset::query()->where('token_hash', hash('sha256', $token))->whereNull('used_at')->where('expires_at', '>', now())->first();
    }

    public function resetForm(string $token): View|RedirectResponse
    {
        if (! $this->resetRow($token)) {
            return redirect()->route('admin.password.request')->with('error', 'This reset link is invalid or has expired. Please request a new one.');
        }

        return view('admin.auth.reset', ['token' => $token]);
    }

    public function reset(Request $r, string $token): RedirectResponse
    {
        $row = $this->resetRow($token);
        if (! $row) {
            return redirect()->route('admin.password.request')->with('error', 'This reset link is invalid or has expired.');
        }
        $data = $this->check($r, ['password' => 'required|string|min:10|max:200|confirmed']);
        $admin = Admin::query()->findOrFail($row->admin_id);
        DB::transaction(function () use ($row, $data, $admin) {
            $admin->update(['password' => $data['password'], 'remember_token' => null]);
            $row->update(['used_at' => now()]);
        });
        Activity::log('auth.password_reset', 'Password reset via email link', 'admin', $admin->id, $admin);

        return redirect()->route('admin.login')->with('success', 'Your password was changed. Please sign in.');
    }
}
