<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    public const PERMISSIONS = [
        'bookings' => 'Bookings',
        'inquiries' => 'Inquiries & quote requests',
        'reviews' => 'Reviews',
        'tours' => 'Tours, categories, destinations & FAQs',
        'blog' => 'Blog',
        'content' => 'Homepage, pages & menus',
        'media' => 'Media library',
        'analytics' => 'Analytics',
        'email_logs' => 'Email logs',
    ];

    /** Super-admin-only areas: settings, administrators, system tools, activity log. */
    public const SUPER_ONLY = ['settings', 'users', 'system', 'activity'];

    public const ROLES = [
        'super_admin' => 'Super Admin',
        'admin' => 'Administrator',
        'editor' => 'Editor',
    ];

    public const ROLE_DEFAULTS = [
        'admin' => ['bookings', 'inquiries', 'reviews', 'tours', 'blog', 'content', 'media', 'analytics', 'email_logs'],
        'editor' => ['reviews', 'tours', 'blog', 'content', 'media'],
    ];

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'permissions' => 'array',
            'notify_bookings' => 'boolean',
            'notify_inquiries' => 'boolean',
            'notify_system' => 'boolean',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function isSuper(): bool
    {
        return $this->role === 'super_admin';
    }

    /** @return list<string> */
    public function permissionList(): array
    {
        if ($this->isSuper()) {
            return array_merge(array_keys(self::PERMISSIONS), self::SUPER_ONLY);
        }
        $perms = $this->permissions ?: (self::ROLE_DEFAULTS[$this->role] ?? []);

        return array_values(array_intersect($perms, array_keys(self::PERMISSIONS)));
    }

    public function hasPermission(string $permission): bool
    {
        return $this->is_active && in_array($permission, $this->permissionList(), true);
    }

    protected function roleLabel(): Attribute
    {
        return Attribute::get(fn () => self::ROLES[$this->role] ?? $this->role);
    }
}
