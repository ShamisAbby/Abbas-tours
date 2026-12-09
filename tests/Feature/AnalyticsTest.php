<?php

namespace Tests\Feature;

use App\Models\Pageview;
use App\Services\Analytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function beacon(array $payload, array $headers = [])
    {
        return $this->withHeaders(array_merge(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120'], $headers))
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.77'])
            ->post('/a', ['d' => json_encode($payload)]);
    }

    public function test_page_views_are_stored_without_ip_or_cookies(): void
    {
        $res = $this->beacon(['p' => '/safaris', 'r' => 'https://www.google.de/', 't' => 'listing', 'w' => 1440, 'l' => 'de-DE', 'tz' => 'Europe/Berlin']);
        $res->assertNoContent();
        $this->assertEmpty($res->headers->getCookies());
        $row = Pageview::query()->firstOrFail();
        $this->assertSame('search', $row->source);
        $this->assertSame('DE', $row->country);
        $this->assertSame('de', $row->browser_lang);
        $this->assertStringNotContainsString('203.0.113.77', json_encode($row->toArray()));
        $this->assertSame(64, strlen($row->visitor_hash));
    }

    public function test_bots_dnt_and_admin_pages_are_not_counted(): void
    {
        $this->beacon(['p' => '/'], ['User-Agent' => 'Googlebot/2.1']);
        $this->beacon(['p' => '/'], ['DNT' => '1']);
        $this->beacon(['p' => '/'], ['Sec-GPC' => '1']);
        $this->beacon(['p' => '/admin/bookings']);
        $this->assertSame(0, Pageview::query()->count());
    }

    public function test_report_counts_visitors(): void
    {
        $this->beacon(['p' => '/']);
        $this->beacon(['p' => '/touren']);
        $r = Analytics::report(now()->toDateString(), now()->toDateString());
        $this->assertSame(2, $r['views']);
        $this->assertSame(1, $r['visitors']);
    }
}
