<?php

namespace Tests;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Tour;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** A published + verified tour (only such tours are visible publicly). */
    protected function tour(array $attrs = [], bool $public = true): Tour
    {
        $cat = Category::query()->firstOrCreate(['slug' => 'testkategorie'], ['name' => 'Testkategorie', 'region' => 'zanzibar', 'is_visible' => true]);

        return Tour::query()->create(array_merge([
            'title' => 'Testtour '.uniqid(), 'slug' => 'testtour-'.uniqid(), 'region' => 'zanzibar', 'tour_type' => 'excursion',
            'category_id' => $cat->id, 'summary' => 'Kurzbeschreibung', 'description' => '<p>Beschreibung</p>', 'duration' => 'Ca. 4 Stunden',
            'pricing_mode' => 'per_person', 'base_price' => 100, 'tier_price_type' => 'per_person',
            'min_participants' => 1, 'max_participants' => 10,
            'status' => $public ? 'published' : 'draft', 'verified_at' => $public ? now() : null,
            'checklist' => $public ? array_fill_keys(array_keys(Tour::CHECKLIST), true) : [],
            'image' => 'assets/img/scenes/beach.jpg',
        ], $attrs));
    }

    protected function admin(string $role = 'super_admin', ?array $permissions = null): Admin
    {
        return Admin::query()->create([
            'name' => 'Admin '.$role, 'email' => $role.uniqid().'@example.com', 'password' => 'Secret-Password-1',
            'role' => $role, 'permissions' => $permissions, 'is_active' => true,
        ]);
    }

    /** Valid spam-guard fields (time stamp older than the 3-second minimum). */
    protected function guard(): array
    {
        $t = (string) (time() - 10);

        return ['_ts' => $t.'.'.hash_hmac('sha256', $t, config('app.key').'form'), 'website' => ''];
    }

    protected function bookingData(Tour $tour, array $over = []): array
    {
        return array_merge([
            'tour_slug' => $tour->slug, 'travel_date' => now()->addMonth()->toDateString(), 'participants' => 2,
            'name' => 'Julia Schneider', 'email' => 'julia@example.de', 'phone' => '+49 151 2345678', 'country' => 'Deutschland',
            'consent' => '1', '_sk' => bin2hex(random_bytes(16)),
        ], $this->guard(), $over);
    }
}
