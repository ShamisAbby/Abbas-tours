<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Catalog;
use App\Services\Content;
use App\Services\Settings;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $sections = Content::homeSections()->each(function ($s) {
            $ids = $s->data['tour_ids'] ?? null;
            $s->setRelation('tours', match ($s->section_key) {
                'hero' => Catalog::featured(null, 8, $ids),
                'featured_zanzibar' => Catalog::featured('excursion', 10, $ids),
                'featured_safaris' => Catalog::featured('safari', 10, $ids),
                default => collect(),
            });
        });
        $home = Content::page('startseite');
        seo()->set([
            'title' => $home?->seo_title ?? (Settings::companyName().' – Private Ausflüge auf Sansibar & Safaris in Tansania'),
            'description' => $home?->seo_description ?? 'Private Ausflüge auf Sansibar, Safaris in der Serengeti und im Ngorongoro-Krater sowie kulturelle und spirituelle Reisen in Tansania – persönlich geplant und auf Deutsch betreut.',
            'canonical' => url('/'),
        ]);

        return view('site.home', [
            'sections' => $sections,
            'categories' => Catalog::publicCategories(),
            'destinations' => Catalog::publicDestinations(),
            'reviews' => Content::approvedReviews(6),
            'reviewStats' => Content::reviewStats(),
            'posts' => Content::latestPosts(4),
            'pageType' => 'home',
        ]);
    }
}
