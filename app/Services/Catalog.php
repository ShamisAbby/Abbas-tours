<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Tour;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

/** Public tour queries. Only published AND verified tours are ever returned (Tour::public()). */
final class Catalog
{
    public const DURATIONS = ['halbtag' => 'Halbtag / Stunden', 'tag' => 'Ganztägig', 'mehrtaegig' => 'Mehrere Tage'];

    private static function base(): Builder
    {
        return Tour::query()->public()->with(['category:id,name,slug', 'destination:id,name,slug', 'tiers']);
    }

    public static function search(array $f, int $perPage = 9): LengthAwarePaginator
    {
        $q = self::base();
        if (in_array($f['region'] ?? '', ['zanzibar', 'tanzania'], true)) {
            $q->whereIn('region', [$f['region'], 'both']);
        }
        if (in_array($f['type'] ?? '', ['excursion', 'safari'], true)) {
            $q->where('tour_type', $f['type']);
        }
        if (! empty($f['category'])) {
            $q->whereHas('category', fn ($c) => $c->where('slug', $f['category']));
        }
        if (! empty($f['destination'])) {
            $q->whereHas('destination', fn ($d) => $d->where('slug', $f['destination']));
        }
        if (! empty($f['q'])) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $f['q']).'%';
            $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('summary', 'like', $like)
                ->orWhereHas('destination', fn ($d) => $d->where('name', 'like', $like))
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like)));
        }
        match ($f['duration'] ?? '') {
            'halbtag' => $q->where(fn ($w) => $w->where('duration', 'like', '%Stunde%')->orWhere('duration', 'like', '%Halbtag%')),
            'tag' => $q->where(fn ($w) => $w->where('duration', 'like', '%Ganztag%')->orWhere('duration', 'like', '1 Tag%')),
            'mehrtaegig' => $q->where('duration', 'like', '%Tage%'),
            default => null,
        };
        match ($f['sort'] ?? '') {
            'name' => $q->orderBy('title'),
            'beliebt' => $q->orderByDesc('views')->orderBy('title'),
            default => $q->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('title'),
        };

        return $q->paginate($perPage, ['*'], 'seite')->withQueryString();
    }

    public static function featured(?string $type = null, int $limit = 8, ?array $ids = null): Collection
    {
        if ($ids) {
            $ids = array_values(array_filter(array_map('intval', $ids)));
            if (! $ids) {
                return new Collection;
            }

            return self::base()->whereIn('tours.id', $ids)->get()->sortBy(fn ($t) => array_search($t->id, $ids))->values();
        }

        return self::base()->where('is_featured', true)
            ->when($type, fn ($q) => $q->where('tour_type', $type))
            ->orderBy('featured_order')->orderBy('title')->limit($limit)->get();
    }

    public static function findPublic(string $slug): ?Tour
    {
        return self::base()->with(['images', 'itinerary', 'faqs', 'options'])->where('slug', $slug)->first();
    }

    public static function related(Tour $tour, int $limit = 3): Collection
    {
        $rows = self::base()->whereIn('tours.id', $tour->related()->pluck('tours.id'))->limit($limit)->get();
        if ($rows->count() < $limit) {
            $more = self::base()->whereNotIn('tours.id', $rows->pluck('id')->push($tour->id))
                ->where(fn ($w) => $w->where('category_id', $tour->category_id)->orWhere('region', $tour->region))
                ->orderByDesc('is_featured')->orderByDesc('views')->limit($limit - $rows->count())->get();
            $rows = $rows->concat($more);
        }

        return $rows;
    }

    /** Categories with their public tours — used by the "Ausflüge" dropdown in the header. */
    public static function menuTree(): array
    {
        return Cache::remember('menu.tours_tree', 600, function () {
            $tours = Tour::query()->public()->orderBy('sort_order')->orderBy('title')->get(['id', 'title', 'slug', 'category_id'])->groupBy('category_id');

            return Category::query()->where('is_visible', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug', 'region'])
                ->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug, 'region' => $c->region, 'tours' => ($tours[$c->id] ?? collect())->map(fn ($t) => ['title' => $t->title, 'slug' => $t->slug])->all()])
                ->filter(fn ($c) => count($c['tours']) > 0)->values()->all();
        });
    }

    public static function publicCategories(?string $region = null): Collection
    {
        return Category::query()->where('is_visible', true)
            ->when($region, fn ($q) => $q->whereIn('region', [$region, 'both']))
            ->withCount(['tours as tour_count' => fn ($t) => $t->public()])
            ->orderBy('sort_order')->orderBy('name')->get();
    }

    public static function publicDestinations(?string $region = null): Collection
    {
        return Destination::query()->where('is_published', true)
            ->when($region, fn ($q) => $q->where('region', $region))
            ->withCount(['tours as tour_count' => fn ($t) => $t->public()])
            ->orderBy('sort_order')->orderBy('name')->get();
    }

    public static function forgetCaches(): void
    {
        Content::forgetMenus();
    }
}
