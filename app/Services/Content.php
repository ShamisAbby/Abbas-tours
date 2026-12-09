<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\HomeSection;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Review;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/** Menus, homepage sections, CMS pages, reviews and blog teasers. */
final class Content
{
    public const MENU_LOCATIONS = ['header' => 'Header menu', 'footer' => 'Footer – explore', 'footer_legal' => 'Footer – legal'];

    public const LINK_TYPES = ['url' => 'Link (internal path or external URL)', 'tours_dropdown' => '"Ausflüge" dropdown (categories & tours, automatic)'];

    public static function menu(string $location): array
    {
        return Cache::remember('menu.'.$location, 600, function () use ($location) {
            $items = MenuItem::query()->where('location', $location)->where('is_visible', true)->orderBy('sort_order')->orderBy('id')->get()->map->toArray();
            $children = $items->whereNotNull('parent_id')->groupBy('parent_id');

            return $items->whereNull('parent_id')->map(fn ($i) => $i + ['children' => ($children[$i['id']] ?? collect())->values()->all()])->values()->all();
        });
    }

    public static function forgetMenus(): void
    {
        foreach (array_keys(self::MENU_LOCATIONS) as $loc) {
            Cache::forget('menu.'.$loc);
        }
        Cache::forget('menu.tours_tree');
    }

    public static function homeSections(bool $visibleOnly = true): Collection
    {
        // The old booking call-to-action band was retired; ignore any leftover row.
        return HomeSection::query()->where('section_key', '!=', 'cta')->when($visibleOnly, fn ($q) => $q->where('is_visible', true))->orderBy('sort_order')->orderBy('id')->get();
    }

    public static function page(string $slug): ?Page
    {
        return Page::query()->where('slug', $slug)->where('status', 'published')->first();
    }

    public static function approvedReviews(int $limit = 6, ?int $tourId = null): Collection
    {
        return Review::query()->approved()->with('tour:id,title,slug')
            ->when($tourId, fn ($q) => $q->where('tour_id', $tourId))
            ->orderByDesc('approved_at')->orderByDesc('id')->limit($limit)->get();
    }

    public static function reviewStats(): array
    {
        $q = Review::query()->approved();
        $n = (clone $q)->count();

        return ['count' => $n, 'average' => $n ? round((float) $q->avg('rating'), 1) : null];
    }

    public static function latestPosts(int $limit = 4): Collection
    {
        return BlogPost::query()->live()->with('category:id,name,slug')->orderByDesc('is_featured')->orderByDesc('published_at')->limit($limit)->get();
    }

    public static function faqs(?string $group = null): Collection
    {
        return Faq::query()->where('is_visible', true)->when($group, fn ($q) => $q->where('group_name', $group))
            ->orderBy('group_name')->orderBy('sort_order')->orderBy('id')->get();
    }
}
