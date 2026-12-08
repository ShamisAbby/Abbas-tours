<?php

namespace Tests\Unit;

use App\Services\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_per_person_price_and_options(): void
    {
        $tour = $this->tour(['base_price' => 120]);
        $opt = $tour->options()->create(['name' => 'Mittagessen', 'price' => 15, 'price_type' => 'per_person', 'is_active' => true]);
        $once = $tour->options()->create(['name' => 'Transfer', 'price' => 40, 'price_type' => 'per_booking', 'is_active' => true]);
        $inactive = $tour->options()->create(['name' => 'Alt', 'price' => 999, 'price_type' => 'per_booking', 'is_active' => false]);

        $q = Pricing::quote($tour->fresh(), 3, [$opt->id, $once->id, $inactive->id, 99999]);
        $this->assertSame(360.0, $q['base_total']);
        $this->assertSame(85.0, $q['options_total']);
        $this->assertSame(445.0, $q['total']);
        $this->assertCount(2, $q['options']);
        $this->assertSame('ab 120 € p. P.', Pricing::label($tour));
    }

    public function test_group_tiers_use_the_matching_rate_not_a_multiplied_single_price(): void
    {
        $tour = $this->tour(['pricing_mode' => 'group_tiers', 'base_price' => null]);
        foreach ([[1, 1, 400], [2, 2, 295], [3, 5, 230], [6, null, 199]] as [$a, $b, $p]) {
            $tour->tiers()->create(['min_people' => $a, 'max_people' => $b, 'price' => $p]);
        }
        $tour = $tour->fresh();
        $this->assertSame(590.0, Pricing::quote($tour, 2)['total']);
        $this->assertSame(920.0, Pricing::quote($tour, 4)['total']);
        $this->assertSame(1393.0, Pricing::quote($tour, 7)['total']);
        $this->assertSame(199.0, Pricing::fromPrice($tour));

        $tour->update(['tier_price_type' => 'per_group']);
        $this->assertSame(230.0, Pricing::quote($tour->fresh(), 4)['total']);
    }

    public function test_missing_prices_mean_price_on_request(): void
    {
        $tiersMissing = $this->tour(['pricing_mode' => 'group_tiers', 'base_price' => null]);
        $this->assertTrue(Pricing::quote($tiersMissing, 2)['on_request']);
        $this->assertNull(Pricing::quote($tiersMissing, 2)['total']);
        $this->assertSame('Preis auf Anfrage', Pricing::label($tiersMissing));
        $this->assertSame('Preis auf Anfrage', money(null));
        $this->assertSame('1.234,50 €', money(1234.5));
    }

    public function test_participant_limits_are_reported(): void
    {
        $tour = $this->tour(['min_participants' => 2, 'max_participants' => 4]);
        $this->assertNotEmpty(Pricing::quote($tour, 1)['errors']);
        $this->assertEmpty(Pricing::quote($tour, 3)['errors']);
    }
}
