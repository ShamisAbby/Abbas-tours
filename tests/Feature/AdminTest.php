<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Destination;
use App\Models\HomeSection;
use App\Models\Inquiry;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Tour;
use App\Services\Backup;
use App\Services\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_area_requires_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/bookings')->assertRedirect('/admin/login');
    }

    public function test_login_and_wrong_password(): void
    {
        $admin = $this->admin();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong-password'])->assertSessionHas('error');
        $this->assertGuest('admin');
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Secret-Password-1'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_login_is_rate_limited(): void
    {
        $admin = $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => $admin->email, 'password' => 'nope-'.$i]);
        }
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Secret-Password-1'])->assertSessionHas('error');
        $this->assertGuest('admin');
    }

    public function test_inactive_admins_cannot_sign_in(): void
    {
        $admin = $this->admin();
        $admin->update(['is_active' => false]);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Secret-Password-1']);
        $this->assertGuest('admin');
    }

    public function test_permissions_are_enforced(): void
    {
        $editor = $this->admin('editor');
        $this->actingAs($editor, 'admin')->get('/admin/tours')->assertOk();
        $this->actingAs($editor, 'admin')->get('/admin/bookings')->assertForbidden();
        $this->actingAs($editor, 'admin')->get('/admin/settings')->assertForbidden();
        $this->flushSession();
        $admin = $this->admin('admin');
        $this->actingAs($admin, 'admin')->get('/admin/bookings')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/system')->assertForbidden();
        $this->flushSession();
        $custom = $this->admin('admin', ['blog']);
        $this->actingAs($custom, 'admin')->get('/admin/blog')->assertOk();
        $this->actingAs($custom, 'admin')->get('/admin/tours')->assertForbidden();
    }

    public function test_all_admin_pages_render(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs($this->admin(), 'admin');
        $id = fn (string $model) => $model::query()->min('id');
        foreach (['/admin', '/admin/bookings', '/admin/inquiries', '/admin/reviews', '/admin/tours', '/admin/tours/create', '/admin/tours/'.$id(Tour::class).'/edit', '/admin/categories', '/admin/destinations', '/admin/destinations/'.$id(Destination::class).'/edit', '/admin/faqs', '/admin/blog', '/admin/blog/create', '/admin/blog/'.$id(BlogPost::class).'/edit', '/admin/blog/'.$id(BlogPost::class).'/preview', '/admin/blog/taxonomy', '/admin/homepage', '/admin/homepage/'.$id(HomeSection::class), '/admin/pages', '/admin/pages/'.$id(Page::class).'/edit', '/admin/menus', '/admin/redirects', '/admin/media', '/admin/analytics', '/admin/analytics?range=12m', '/admin/email-logs', '/admin/settings', '/admin/settings?tab=email', '/admin/users', '/admin/activity', '/admin/system', '/admin/profile'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_tour_cannot_be_published_without_complete_verification(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $data = ['title' => 'Neue Tour', 'region' => 'zanzibar', 'tour_type' => 'excursion', 'pricing_mode' => 'on_request', 'tier_price_type' => 'per_person', 'min_participants' => 1, 'max_participants' => 8, 'status' => 'published', 'summary' => 'Kurz', 'description' => '<p>Text</p>', 'duration' => '3 Stunden', 'image' => 'assets/img/scenes/beach.jpg'];
        $this->post('/admin/tours', $data)->assertSessionHas('warning');
        $tour = Tour::query()->where('title', 'Neue Tour')->firstOrFail();
        $this->assertSame('draft', $tour->status);
        $this->assertNull($tour->verified_at);

        $data['category_id'] = $this->tour()->category_id;
        $data['checklist'] = array_fill_keys(array_keys(Tour::CHECKLIST), '1');
        $this->post('/admin/tours/'.$tour->id, $data)->assertSessionHas('success');
        $this->assertTrue($tour->fresh()->isPublic());
    }

    public function test_overlapping_price_tiers_are_rejected(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $tour = $this->tour();
        $data = $tour->only(['title', 'region', 'tour_type', 'min_participants', 'max_participants']) + ['pricing_mode' => 'group_tiers', 'tier_price_type' => 'per_person', 'status' => 'draft',
            'tiers' => [['min_people' => 1, 'max_people' => 3, 'price' => 300], ['min_people' => 3, 'max_people' => '', 'price' => 200]]];
        $this->post('/admin/tours/'.$tour->id, $data)->assertSessionHasErrors('tiers');
    }

    public function test_changing_a_slug_creates_a_redirect(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $tour = $this->tour(['slug' => 'alter-name']);
        $data = $tour->only(['title', 'region', 'tour_type', 'pricing_mode', 'tier_price_type', 'min_participants', 'max_participants', 'status']) + ['slug' => 'neuer-name', 'base_price' => 100];
        $this->post('/admin/tours/'.$tour->id, $data);
        $this->get('/touren/alter-name')->assertRedirect('/touren/neuer-name');
    }

    public function test_opening_an_inquiry_marks_it_opened(): void
    {
        $i = Inquiry::query()->create(['type' => 'contact', 'name' => 'Eva', 'email' => 'eva@example.de', 'message' => 'Hallo', 'status' => 'new', 'submission_key' => bin2hex(random_bytes(16))]);
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->get('/admin/inquiries/'.$i->id)->assertOk();
        $this->assertSame('opened', $i->fresh()->status);
        $this->assertSame($admin->id, $i->fresh()->opened_by);
    }

    public function test_smtp_password_is_encrypted_and_never_shown(): void
    {
        $this->actingAs($this->admin(), 'admin')->post('/admin/settings', ['tab' => 'email', 'smtp_host' => 'smtp.example.com', 'smtp_port' => 587, 'smtp_encryption' => 'tls', 'smtp_password' => 'Sup3rGeheim!']);
        $stored = Setting::query()->where('setting_key', 'smtp_password')->value('setting_value');
        $this->assertNotSame('Sup3rGeheim!', $stored);
        $this->assertStringNotContainsString('Sup3rGeheim', $stored);
        $this->assertSame('Sup3rGeheim!', Settings::get('smtp_password'));
        $this->get('/admin/settings?tab=email')->assertDontSee('Sup3rGeheim!');
        // Saving again with an empty password keeps the stored one.
        $this->post('/admin/settings', ['tab' => 'email', 'smtp_host' => 'smtp.example.com', 'smtp_port' => 587, 'smtp_encryption' => 'tls', 'smtp_password' => '']);
        $this->assertSame('Sup3rGeheim!', Settings::get('smtp_password'));
    }

    public function test_super_admin_cannot_be_deleted_or_demoted(): void
    {
        $super = $this->admin();
        $other = $this->admin('admin');
        $this->actingAs($super, 'admin')->post('/admin/users/'.$super->id.'/delete')->assertSessionHas('error');
        $this->post('/admin/users/'.$other->id, ['name' => 'X', 'email' => $other->email, 'role' => 'super_admin']);
        $this->assertSame('admin', $other->fresh()->role);
    }

    public function test_cache_clear_keeps_data_and_backup_restores(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $tour = $this->tour();
        $this->post('/admin/system/cache')->assertSessionHas('success');
        $this->assertTrue($tour->fresh()->exists);

        $name = Backup::create();
        $tour->delete();
        Backup::restore(Backup::path($name));
        $this->assertTrue(Tour::query()->whereKey($tour->id)->exists());
        @unlink(Backup::path($name));
    }
}
