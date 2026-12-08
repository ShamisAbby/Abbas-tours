<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Tour;
use App\Services\Catalog;
use App\Services\Content;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TourController extends Controller
{
    private function listing(Request $r, array $fixed, array $meta): View
    {
        $filters = array_merge([
            'q' => mb_substr((string) $r->query('q', ''), 0, 80),
            'region' => (string) $r->query('region', ''),
            'category' => (string) $r->query('kategorie', ''),
            'destination' => (string) $r->query('reiseziel', ''),
            'duration' => (string) $r->query('dauer', ''),
            'sort' => (string) $r->query('sortierung', ''),
            'type' => (string) $r->query('typ', ''),
        ], $fixed);
        $tours = Catalog::search($filters, (int) config('site.per_page.tours', 9));
        abort_if($tours->currentPage() > 1 && $tours->isEmpty(), 404);

        $canonical = url($r->path() === '/' ? '/' : $r->path()).($tours->currentPage() > 1 ? '?seite='.$tours->currentPage() : '');
        seo()->set(['title' => $meta['seo_title'] ?? $meta['title'], 'description' => $meta['description'], 'canonical' => $canonical, 'image' => $meta['image'] ?? null]);
        if ($r->query('q') || $r->query('dauer') || $r->query('sortierung')) {
            seo()->set(['noindex' => true]);
        }
        seo()->breadcrumbs($meta['crumbs'] ?? [$meta['title'] => null]);

        return view('site.tours.index', [
            'tours' => $tours, 'filters' => $filters, 'fixed' => $fixed, 'meta' => $meta,
            'categories' => Catalog::publicCategories(), 'destinations' => Catalog::publicDestinations(),
            'pageType' => 'listing',
        ]);
    }

    public function all(Request $r): View
    {
        return $this->listing($r, [], [
            'title' => 'Alle Touren & Safaris', 'eyebrow' => 'Sansibar & Tansania',
            'intro' => 'Finden Sie Ihr Erlebnis: private Ausflüge auf Sansibar, Safaris in Tansanias Nationalparks und kulturelle Reisen.',
            'description' => 'Alle privaten Touren auf Sansibar und Safaris in Tansania im Überblick – filtern nach Reiseziel, Kategorie und Dauer.',
        ]);
    }

    public function excursions(Request $r): View
    {
        return $this->listing($r, ['type' => 'excursion'], [
            'title' => 'Ausflüge auf Sansibar', 'eyebrow' => 'Private Ausflüge',
            'intro' => 'Stone Town, Gewürzfarmen, Bootsausflüge und einsame Strände – unsere privaten Ausflüge auf Sansibar planen wir individuell und in Ihrem Tempo.',
            'seo_title' => 'Private Ausflüge auf Sansibar buchen',
            'description' => 'Private Ausflüge auf Sansibar buchen: Stone Town Führung, Bootstouren, Kultur- und Naturerlebnisse – individuell geplant mit lokalen Guides.',
        ]);
    }

    public function safaris(Request $r): View
    {
        return $this->listing($r, ['type' => 'safari'], [
            'title' => 'Safaris in Tansania', 'eyebrow' => 'Private Safaris',
            'intro' => 'Serengeti, Ngorongoro-Krater, Tarangire und mehr: private Safaris in Tansania mit erfahrenen Fahrer-Guides – vom Kurztrip ab Sansibar bis zur Rundreise.',
            'seo_title' => 'Tansania Safari buchen – private Safaris',
            'description' => 'Private Safari in Tansania buchen: Serengeti, Ngorongoro-Krater und Tarangire mit erfahrenen Guides. Gruppenpreise nach Teilnehmerzahl.',
        ]);
    }

    public function spiritual(Request $r): View
    {
        $cat = Category::query()->where('slug', 'spirituelle-reisen')->first();

        return $this->listing($r, ['category' => 'spirituelle-reisen'], [
            'title' => 'Spirituelle Reisen', 'eyebrow' => 'Glaube, Geschichte & Kultur',
            'intro' => $cat?->description ?: 'Entdecken Sie das religiöse und kulturelle Erbe Sansibars und Tansanias – respektvoll begleitet von ortskundigen Guides.',
            'seo_title' => 'Spirituelle Reisen auf Sansibar & in Tansania',
            'description' => 'Spirituelle und kulturelle Reisen auf Sansibar und in Tansania: islamisches Erbe in Stone Town, historische Missionsorte und religiöse Stätten – respektvoll begleitet.',
            'image' => $cat?->image,
            'spiritual' => true,
        ]);
    }

    public function category(Request $r, string $slug): View|RedirectResponse
    {
        $cat = Category::query()->where('slug', $slug)->where('is_visible', true)->firstOrFail();
        if ($cat->slug === 'spirituelle-reisen') {
            return redirect()->route('tours.spiritual', status: 301);
        }

        return $this->listing($r, ['category' => $cat->slug], [
            'title' => $cat->name, 'eyebrow' => Tour::REGIONS[$cat->region] ?? 'Kategorie',
            'intro' => $cat->description ?: '', 'seo_title' => $cat->seo_title ?: $cat->name,
            'description' => $cat->seo_description ?: str_limit($cat->description ?: $cat->name.' – private Touren auf Sansibar und in Tansania.', 155),
            'image' => $cat->image, 'crumbs' => ['Touren' => 'touren', $cat->name => null],
        ]);
    }

    public function show(string $slug): View
    {
        $tour = Catalog::findPublic($slug) ?? abort(404, 'Diese Tour wurde nicht gefunden.');
        Tour::query()->whereKey($tour->id)->increment('views');

        seo()->set([
            'title' => $tour->seo_title ?: $tour->title,
            'description' => $tour->seo_description ?: ($tour->summary ?: str_limit($tour->description, 155)),
            'canonical' => route('tours.show', $tour->slug),
            'image' => $tour->image ?: $tour->images->first()?->path,
            'type' => 'product',
        ]);
        $listing = $tour->tour_type === 'safari' ? ['Safaris' => 'safaris'] : ['Ausflüge' => 'ausfluege'];
        seo()->breadcrumbs($listing + [$tour->title => null])->tourSchema($tour)->faqSchema($tour->faqs);

        return view('site.tours.show', [
            'tour' => $tour,
            'related' => Catalog::related($tour),
            'reviews' => Content::approvedReviews(4, $tour->id),
            'pageType' => 'tour', 'pageId' => $tour->id,
        ]);
    }

    public function destinations(): View
    {
        seo()->set(['title' => 'Reiseziele auf Sansibar & in Tansania', 'description' => 'Reiseziele auf Sansibar und in Tansania: Stone Town, Nungwi, Serengeti, Ngorongoro-Krater, Kilimandscharo und mehr – mit passenden privaten Touren.', 'canonical' => route('destinations.index')])
            ->breadcrumbs(['Reiseziele' => null]);

        return view('site.destinations.index', [
            'zanzibar' => Catalog::publicDestinations('zanzibar'),
            'tanzania' => Catalog::publicDestinations('tanzania'),
            'pageType' => 'listing',
        ]);
    }

    public function destination(string $slug): View
    {
        $d = Destination::query()->where('slug', $slug)->where('is_published', true)->firstOrFail();
        $tours = Catalog::search(['destination' => $d->slug], 12);
        seo()->set(['title' => $d->seo_title ?: $d->name, 'description' => $d->seo_description ?: ($d->summary ?: str_limit($d->description, 155)), 'canonical' => route('destinations.show', $d->slug), 'image' => $d->image])
            ->breadcrumbs(['Reiseziele' => 'reiseziele', $d->name => null]);

        return view('site.destinations.show', ['d' => $d, 'tours' => $tours, 'gallery' => (array) $d->gallery, 'pageType' => 'destination', 'pageId' => $d->id]);
    }
}
