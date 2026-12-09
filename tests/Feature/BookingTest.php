<?php

namespace Tests\Feature;

use App\Mail\BrandedMail;
use App\Models\Booking;
use App\Models\EmailLog;
use App\Models\Inquiry;
use App\Services\Bookings;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_request_is_received_never_auto_confirmed(): void
    {
        Mail::fake();
        $tour = $this->tour(['base_price' => 150]);
        $res = $this->post('/buchen', $this->bookingData($tour, ['participants' => 3]));
        $b = Booking::query()->firstOrFail();
        $res->assertRedirectContains('/buchen/danke/'.$b->reference);
        $this->assertSame('received', $b->status);
        $this->assertEquals(450, (float) $b->estimated_total);
        $this->assertMatchesRegularExpression('/^BK-\d{6}-[A-Z0-9]{5}$/', $b->reference);
        $this->assertNotEmpty($b->tracking_token_hash);
        $this->assertSame(1, EmailLog::query()->where('type', 'booking_received')->count());
        $this->get($res->headers->get('Location'))->assertOk()->assertSee('noch nicht bestätigt');
    }

    public function test_price_is_recalculated_on_the_server(): void
    {
        $tour = $this->tour(['base_price' => 80]);
        $this->post('/buchen', $this->bookingData($tour, ['participants' => 2, 'estimated_total' => 1]));
        $this->assertEquals(160, (float) Booking::query()->first()->estimated_total);
    }

    public function test_validation_and_participant_limits(): void
    {
        $tour = $this->tour(['max_participants' => 4]);
        $this->from('/buchen?tour='.$tour->slug)->post('/buchen', $this->bookingData($tour, ['email' => 'kaputt', 'travel_date' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors(['email', 'travel_date']);
        $this->post('/buchen', $this->bookingData($tour, ['participants' => 9]))->assertSessionHasErrors('participants');
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_duplicate_submissions_create_one_booking(): void
    {
        $tour = $this->tour();
        $data = $this->bookingData($tour);
        $this->post('/buchen', $data);
        $this->post('/buchen', $data);
        $this->post('/buchen', array_merge($data, ['_sk' => bin2hex(random_bytes(16))])); // same person/tour/date within 10 min
        $this->assertSame(1, Booking::query()->count());
    }

    public function test_bots_are_rejected(): void
    {
        $tour = $this->tour();
        $this->post('/buchen', $this->bookingData($tour, ['website' => 'http://spam.example']))->assertStatus(422);
        $t = (string) time();
        $this->post('/buchen', $this->bookingData($tour, ['_ts' => $t.'.'.hash_hmac('sha256', $t, config('app.key').'form')]))->assertStatus(422);
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_tracking_link_requires_the_secret_token(): void
    {
        $tour = $this->tour();
        $r = Bookings::create($tour, $this->bookingData($tour, ['submission_key' => bin2hex(random_bytes(16))]));
        $this->get('/buchung/status/'.$r['booking']->reference.'?token='.$r['token'])->assertOk()->assertSee('Eingegangen');
        $this->get('/buchung/status/'.$r['booking']->reference.'?token=falsch')->assertRedirect('/buchung/status');
        $this->post('/buchung/status', ['reference' => $r['booking']->reference, 'email' => 'julia@example.de'])->assertRedirectContains('token=');
    }

    public function test_admin_confirmation_generates_pdf_and_emails_it(): void
    {
        Mail::fake();
        Storage::fake('local');
        $tour = $this->tour();
        $b = Bookings::create($tour, $this->bookingData($tour, ['submission_key' => bin2hex(random_bytes(16))]))['booking'];
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post('/admin/bookings/'.$b->id.'/status', ['to' => 'confirmed'])->assertRedirect();
        $b->refresh();
        $this->assertSame('confirmed', $b->status);
        $this->assertSame($admin->id, $b->confirmed_by);
        Storage::disk('local')->assertExists($b->pdf_path);
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($b->pdf_path));
        $this->assertSame('sent', EmailLog::query()->where('type', 'booking_confirmed')->value('status'));
        Mail::assertSent(BrandedMail::class, fn ($m) => $m->template === 'booking_confirmed' && count($m->files) === 1);
        $this->assertSame(2, $b->history()->count());
    }

    public function test_invalid_status_transitions_are_refused(): void
    {
        $tour = $this->tour();
        $b = Bookings::create($tour, $this->bookingData($tour, ['submission_key' => bin2hex(random_bytes(16))]))['booking'];
        $this->actingAs($this->admin(), 'admin')->post('/admin/bookings/'.$b->id.'/status', ['to' => 'completed'])->assertSessionHas('error');
        $this->assertSame('received', $b->fresh()->status);
    }

    public function test_failed_email_is_logged_with_reason(): void
    {
        Settings::setMany(['smtp_host' => '127.0.0.1', 'smtp_port' => '1', 'smtp_password' => 'geheim-123']);
        $tour = $this->tour();
        Bookings::create($tour, $this->bookingData($tour, ['submission_key' => bin2hex(random_bytes(16))]));
        $log = EmailLog::query()->where('type', 'booking_received')->firstOrFail();
        $this->assertSame('failed', $log->status);
        $this->assertNotEmpty($log->error);
        $this->assertStringNotContainsString('geheim-123', $log->error);
    }

    public function test_quote_popup_returns_json(): void
    {
        $this->postJson('/angebot', ['name' => 'Tom', 'email' => 'tom@example.de', 'tour_interest' => 'Stone Town', 'people' => 2, 'consent' => '1'] + $this->guard())
            ->assertOk()->assertJson(['ok' => true]);
        $this->postJson('/angebot', ['name' => '', 'consent' => '1'] + $this->guard())->assertStatus(422)->assertJsonValidationErrors(['name', 'email']);
        $this->assertSame('quote', Inquiry::query()->first()->type);
    }
}
