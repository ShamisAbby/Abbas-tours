<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Redirect;
use App\Models\Review;
use App\Models\Tour;
use App\Services\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_main_pages_render_in_german(): void
    {
        $this->seed(DatabaseSeeder::class);
        foreach (['/', '/ausfluege', '/safaris', '/spirituelle-reisen', '/touren', '/reiseziele', '/blog', '/bewertungen', '/haeufige-fragen', '/kontakt', '/buchen', '/buchung/status', '/ueber-uns', '/impressum', '/datenschutz', '/agb'] as $url) {
            $this->get($url)->assertOk()->assertSee('lang="de"', false)->assertSee('Website entwickelt von <a href="https://shamisaziz.com"', false)->assertSee('>Shamis Aziz</a>', false);
        }
        $this->get('/gibt-es-nicht')->assertNotFound()->assertSee('Seite nicht gefunden');
    }

    public function test_seeded_tours_stay_hidden_until_verified(): void
    {
        $this->seed(DatabaseSeeder::class);
        $draft = Tour::query()->first();
        $this->assertNull($draft->verified_at);
        $this->get('/touren/'.$draft->slug)->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/touren/'.$draft->slug);
    }

    public function test_unverified_published_tour_is_not_public(): void
    {
        $tour = $this->tour(['status' => 'published', 'verified_at' => null]);
        $this->get('/touren/'.$tour->slug)->assertNotFound();
        $public = $this->tour();
        $this->get('/touren/'.$public->slug)->assertOk()->assertSee($public->title)->assertSee('100 €', false);
    }

    public function test_tour_schema_has_offer_only_with_real_price(): void
    {
        $priced = $this->tour();
        $this->get('/touren/'.$priced->slug)->assertSee('"@type":"Offer"', false);
        $onRequest = $this->tour(['pricing_mode' => 'on_request', 'base_price' => null]);
        $this->get('/touren/'.$onRequest->slug)->assertDontSee('"@type":"Offer"', false)->assertSee('Preis auf Anfrage');
    }

    public function test_normal_pages_set_no_cookies(): void
    {
        $this->tour();
        $response = $this->get('/');
        $this->assertEmpty($response->headers->getCookies(), 'The homepage must not set cookies.');
        $this->assertEmpty($this->get('/touren')->headers->getCookies());
    }

    public function test_only_approved_reviews_are_shown(): void
    {
        Review::query()->create(['name' => 'Anna', 'rating' => 5, 'body' => 'Freigegebene Bewertung', 'status' => 'approved', 'approved_at' => now()]);
        Review::query()->create(['name' => 'Bernd', 'rating' => 4, 'body' => 'Noch nicht geprüfte Bewertung', 'status' => 'pending']);
        $this->get('/bewertungen')->assertSee('Freigegebene Bewertung')->assertDontSee('Noch nicht geprüfte Bewertung');
    }

    public function test_submitted_review_is_pending(): void
    {
        $this->post('/bewertungen', ['name' => 'Carla', 'email' => 'c@example.de', 'rating' => 5, 'body' => 'Ein wunderbarer Tag in Stone Town mit tollem Guide.', 'consent' => '1'] + $this->guard())
            ->assertRedirect('/bewertungen');
        $this->assertSame('pending', Review::query()->first()->status);
    }

    public function test_scheduled_blog_posts_appear_only_after_their_date(): void
    {
        BlogPost::query()->create(['title' => 'Zukunft', 'slug' => 'zukunft', 'content' => 'x', 'status' => 'scheduled', 'published_at' => now()->addDay()]);
        BlogPost::query()->create(['title' => 'Entwurf', 'slug' => 'entwurf', 'content' => 'x', 'status' => 'draft']);
        $this->get('/blog/zukunft')->assertNotFound();
        $this->get('/blog/entwurf')->assertNotFound();
        $this->travel(2)->days();
        $this->get('/blog/zukunft')->assertOk();
    }

    public function test_redirects_are_applied_for_old_urls(): void
    {
        Redirect::query()->create(['from_path' => '/alte-seite', 'to_path' => '/safaris', 'status_code' => 301]);
        $this->get('/alte-seite')->assertRedirect('/safaris')->assertStatus(301);
    }

    public function test_maintenance_mode_returns_503_but_admins_still_work(): void
    {
        Settings::set('maintenance_mode', '1');
        $this->get('/')->assertStatus(503)->assertHeader('Retry-After');
        $this->get('/admin/login')->assertOk();
        $this->actingAs($this->admin(), 'admin')->get('/')->assertOk();
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    }

    public function test_newsletter_double_opt_in_flow(): void
    {
        $this->get('/')->assertOk()->assertSee('id="newsletter"', false);
        // Bots (no valid time stamp) get a fake success and nothing is stored.
        $this->post('/newsletter', ['email' => 'bot@example.com', 'consent' => '1'])->assertRedirect();
        $this->assertDatabaseMissing('subscribers', ['email' => 'bot@example.com']);

        $sub = \App\Models\Subscriber::query()->create(['email' => 'a@example.com', 'token' => 'tok123', 'status' => 'pending']);
        $this->get('/newsletter/bestaetigen/tok123')->assertRedirect('/');
        $this->assertSame('confirmed', $sub->fresh()->status);
        $this->get('/newsletter/abmelden/tok123')->assertRedirect('/');
        $this->assertSame('unsubscribed', $sub->fresh()->status);
        $this->get('/newsletter/bestaetigen/nope')->assertRedirect('/')->assertSessionHas('error');
    }
}
