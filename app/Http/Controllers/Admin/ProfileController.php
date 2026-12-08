<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Services\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends AdminController
{
    public function edit(): View
    {
        return view('admin.users.profile', ['title' => 'My profile', 'user' => $this->me()]);
    }

    public function update(Request $r): RedirectResponse
    {
        $me = $this->me();
        $data = $this->check($r, [
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique(Admin::class, 'email')->ignore($me->id)],
            'avatar' => 'nullable|string|max:255',
            'new_password' => 'nullable|string|min:10|max:200|confirmed',
            'current_password' => ['nullable', 'required_with:new_password', fn ($a, $v, $fail) => $r->filled('new_password') && ! Hash::check((string) $v, $me->password) ? $fail('Your current password is incorrect.') : null],
        ], ['email.unique' => 'This email is already used by another administrator.', 'current_password.required_with' => 'Enter your current password to set a new one.']);

        $update = [
            'name' => $data['name'], 'email' => mb_strtolower($data['email']), 'avatar' => $data['avatar'] ?? null ?: null,
            'notify_bookings' => $r->boolean('notify_bookings'),
            'notify_inquiries' => $r->boolean('notify_inquiries'),
            'notify_system' => $r->boolean('notify_system'),
        ];
        $changedPassword = ! empty($data['new_password']);
        if ($changedPassword) {
            $update['password'] = $data['new_password'];
        }
        $me->update($update);
        // A changed password signs out this account's other sessions (auth.session middleware);
        // the current session stays valid.
        Activity::log('profile.updated', $changedPassword ? 'Updated profile and changed password' : 'Updated profile', 'admin', $me->id);

        return $this->ok('admin.profile', 'Your profile was saved.');
    }
}
