<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Services\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends AdminController
{
    public function index(): View
    {
        return view('admin.users.index', ['title' => 'Administrators', 'rows' => Admin::query()->orderByRaw("CASE WHEN role = 'super_admin' THEN 0 ELSE 1 END")->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['title' => 'New administrator', 'back' => route('admin.users.index'), 'u' => new Admin(['role' => 'admin', 'is_active' => true])]);
    }

    public function edit(Admin $user): View
    {
        return view('admin.users.form', ['title' => 'Edit administrator', 'back' => route('admin.users.index'), 'u' => $user]);
    }

    private function save(Request $r, Admin $u): RedirectResponse
    {
        $isNew = ! $u->exists;
        $d = $this->check($r, [
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique(Admin::class, 'email')->ignore($u->id)],
            'role' => 'required|in:admin,editor,super_admin',
            'password' => [$isNew ? 'required' : 'nullable', 'string', 'min:10', 'max:200'],
        ], ['email.unique' => 'This email is already in use.']);
        // There is exactly one Super Admin; the role cannot be granted or removed here.
        $role = $u->role === 'super_admin' ? 'super_admin' : ($d['role'] === 'super_admin' ? 'admin' : $d['role']);
        $u->fill([
            'name' => $d['name'], 'email' => mb_strtolower($d['email']), 'role' => $role,
            'permissions' => $r->boolean('custom_permissions') ? array_values(array_intersect((array) $r->input('permissions', []), array_keys(Admin::PERMISSIONS))) : null,
            // Nobody can deactivate their own account.
            'is_active' => $u->exists && $u->id === $this->me()->id ? true : $r->boolean('is_active'),
        ]);
        if (! empty($d['password'])) {
            $u->password = $d['password'];
        }
        $u->save();
        Activity::log('admin.'.($isNew ? 'created' : 'updated'), ($isNew ? 'Created' : 'Updated').' administrator '.$u->name.' ('.$role.($u->is_active ? '' : ', inactive').')', 'admin', $u->id);

        return $this->ok('admin.users.index', 'Administrator saved.');
    }

    public function store(Request $r): RedirectResponse
    {
        return $this->save($r, new Admin);
    }

    public function update(Request $r, Admin $user): RedirectResponse
    {
        return $this->save($r, $user);
    }

    public function destroy(Admin $user): RedirectResponse
    {
        if ($user->isSuper() || $user->id === $this->me()->id) {
            return back()->with('error', 'The Super Admin and your own account cannot be deleted.');
        }
        $user->delete();
        Activity::log('admin.deleted', 'Deleted administrator '.$user->name.' ('.$user->email.')', 'admin', $user->id);

        return $this->ok('admin.users.index', 'Administrator deleted.');
    }
}
