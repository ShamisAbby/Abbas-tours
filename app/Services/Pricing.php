<?php

namespace App\Services;

use App\Models\Tour;

/**
 * Single source of truth for prices. The browser mirrors this logic for the live
 * estimate (public/assets/js/booking.js), but the server always recalculates.
 *
 * pricing_mode:
 *   on_request  – no public price ("Preis auf Anfrage")
 *   per_person  – base_price × participants
 *   group_tiers – the rate depends on the group size (tour_price_tiers). tier_price_type decides
 *                 whether a tier price is per person or a total for the whole group.
 *                 Group-size rates are never derived by multiplying one fixed price.
 */
final class Pricing
{
    /** @return list<array{min_people:int, max_people:?int, price:float}> */
    public static function tiers(Tour $tour): array
    {
        $tiers = $tour->relationLoaded('tiers') ? $tour->tiers : $tour->tiers()->get();

        return $tiers->map(fn ($t) => ['min_people' => (int) $t->min_people, 'max_people' => $t->max_people === null ? null : (int) $t->max_people, 'price' => (float) $t->price])->all();
    }

    /** @return list<array{id:int, name:string, description:?string, price:float, price_type:string}> */
    public static function options(Tour $tour): array
    {
        $options = $tour->relationLoaded('options') ? $tour->options : $tour->options()->get();

        return $options->where('is_active', true)->values()->map(fn ($o) => ['id' => (int) $o->id, 'name' => $o->name, 'description' => $o->description, 'price' => (float) $o->price, 'price_type' => $o->price_type])->all();
    }

    public static function findTier(array $tiers, int $participants): ?array
    {
        foreach ($tiers as $tier) {
            $min = (int) $tier['min_people'];
            $max = $tier['max_people'] === null || $tier['max_people'] === '' ? null : (int) $tier['max_people'];
            if ($participants >= $min && ($max === null || $participants <= $max)) {
                return $tier;
            }
        }

        return null;
    }

    /**
     * @return array{on_request:bool, per_person:?float, base_total:?float, options:array, options_total:float, total:?float, tier:?array, errors:array}
     */
    public static function quote(Tour $tour, int $participants, array $optionIds = []): array
    {
        $result = ['on_request' => false, 'per_person' => null, 'base_total' => null, 'options' => [], 'options_total' => 0.0, 'total' => null, 'tier' => null, 'errors' => []];
        $min = max(1, (int) ($tour->min_participants ?? 1));
        $max = max($min, (int) ($tour->max_participants ?? 99));
        if ($participants < $min || $participants > $max) {
            $result['errors'][] = sprintf('Für dieses Erlebnis sind %d bis %d Teilnehmer möglich.', $min, $max);
        }

        $mode = $tour->pricing_mode ?? 'on_request';
        if ($mode === 'per_person' && (float) $tour->base_price > 0) {
            $result['per_person'] = round((float) $tour->base_price, 2);
            $result['base_total'] = round($result['per_person'] * $participants, 2);
        } elseif ($mode === 'group_tiers') {
            $tier = self::findTier(self::tiers($tour), $participants);
            if ($tier) {
                $result['tier'] = $tier;
                if (($tour->tier_price_type ?? 'per_person') === 'per_group') {
                    $result['base_total'] = round((float) $tier['price'], 2);
                    $result['per_person'] = round((float) $tier['price'] / $participants, 2);
                } else {
                    $result['per_person'] = round((float) $tier['price'], 2);
                    $result['base_total'] = round((float) $tier['price'] * $participants, 2);
                }
            } else {
                $result['on_request'] = true;
            }
        } else {
            $result['on_request'] = true;
        }

        $byId = [];
        foreach (self::options($tour) as $o) {
            $byId[$o['id']] = $o;
        }
        foreach (array_unique(array_map('intval', $optionIds)) as $id) {
            if (! isset($byId[$id])) {
                continue; // unknown, inactive or another tour's option
            }
            $o = $byId[$id];
            $lineTotal = $o['price_type'] === 'per_booking' ? $o['price'] : $o['price'] * $participants;
            $result['options'][] = ['id' => $id, 'name' => $o['name'], 'price' => $o['price'], 'price_type' => $o['price_type'], 'total' => round($lineTotal, 2)];
            $result['options_total'] += round($lineTotal, 2);
        }
        $result['options_total'] = round($result['options_total'], 2);
        if (! $result['on_request'] && $result['base_total'] !== null) {
            $result['total'] = round($result['base_total'] + $result['options_total'], 2);
        }

        return $result;
    }

    /** Lowest per-person price for "ab € …" labels; null → "Preis auf Anfrage". */
    public static function fromPrice(Tour $tour): ?float
    {
        $mode = $tour->pricing_mode ?? 'on_request';
        if ($mode === 'per_person') {
            return (float) $tour->base_price > 0 ? (float) $tour->base_price : null;
        }
        if ($mode === 'group_tiers') {
            $prices = [];
            foreach (self::tiers($tour) as $t) {
                if (($tour->tier_price_type ?? 'per_person') === 'per_group') {
                    $people = (int) ($t['max_people'] ?: $t['min_people']);
                    $prices[] = $t['price'] / max(1, $people);
                } else {
                    $prices[] = $t['price'];
                }
            }
            $prices = array_filter($prices, fn ($p) => $p > 0);

            return $prices ? round(min($prices), 2) : null;
        }

        return null;
    }

    public static function label(Tour $tour): string
    {
        $from = self::fromPrice($tour);

        return $from === null ? 'Preis auf Anfrage' : 'ab '.money($from).' p. P.';
    }

    /** Data passed to the booking wizard for the live estimate. */
    public static function clientConfig(Tour $tour): array
    {
        return [
            'id' => (int) $tour->id,
            'title' => $tour->title,
            'mode' => $tour->pricing_mode,
            'basePrice' => $tour->base_price !== null ? (float) $tour->base_price : null,
            'tierType' => $tour->tier_price_type,
            'min' => (int) $tour->min_participants,
            'max' => (int) $tour->max_participants,
            'tiers' => array_map(fn ($t) => ['min' => $t['min_people'], 'max' => $t['max_people'], 'price' => $t['price']], self::tiers($tour)),
            'options' => array_map(fn ($o) => ['id' => $o['id'], 'name' => $o['name'], 'description' => $o['description'], 'price' => $o['price'], 'type' => $o['price_type']], self::options($tour)),
        ];
    }
}
