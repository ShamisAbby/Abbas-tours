<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Tour;
use App\Services\Catalog;
use App\Services\Content;
use App\Support\SpamGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $slug): View|RedirectResponse
    {
        if ($slug === 'startseite') {
            return redirect()->route('home', status: 301);
        }
        $page = Content::page($slug) ?? abort(404, 'Seite nicht gefunden');
        seo()->set([
            'title' => $page->seo_title ?: $page->title,
            'description' => $page->seo_description ?: ($page->intro ?: str_limit($page->content, 155)),
            'canonical' => url($page->slug),
            'image' => $page->hero_image,
        ])->breadcrumbs([$page->title => null]);
        $extra = [];
        if ($page->template === 'about') {
            $extra['reviewStats'] = Content::reviewStats();
            $extra['destinations'] = Catalog::publicDestinations()->take(4);
        }

        return view('site.page', ['page' => $page, 'pageType' => 'page', 'pageId' => $page->id] + $extra);
    }

    public function faq(): View
    {
        $faqs = Content::faqs();
        seo()->set(['title' => 'Häufig gestellte Fragen', 'description' => 'Antworten auf häufige Fragen zu Ausflügen auf Sansibar und Safaris in Tansania: Buchung, Bezahlung, Visum, Gesundheit, Kleidung und Reisezeit.', 'canonical' => route('faq')])
            ->breadcrumbs(['Häufig gestellte Fragen' => null])->faqSchema($faqs);

        return view('site.faq', ['groups' => $faqs->groupBy(fn ($f) => $f->group_name ?: 'Allgemein'), 'pageType' => 'page']);
    }

    public function reviews(): View
    {
        seo()->set(['title' => 'Bewertungen unserer Gäste', 'description' => 'Erfahrungen und Bewertungen unserer Gäste zu Ausflügen auf Sansibar und Safaris in Tansania.', 'canonical' => route('reviews')])
            ->breadcrumbs(['Bewertungen' => null]);

        return view('site.reviews', [
            'reviews' => Content::approvedReviews(60),
            'stats' => Content::reviewStats(),
            'tours' => Tour::query()->public()->orderBy('title')->get(['id', 'title']),
            'pageType' => 'page',
        ]);
    }

    /** Reviews are stored as "pending" and only appear after an administrator approved them. */
    public function submitReview(Request $r): RedirectResponse
    {
        if (SpamGuard::isSpam($r)) {
            return redirect()->route('reviews')->with('success', 'Vielen Dank! Ihre Bewertung wird nach Prüfung veröffentlicht.');
        }
        $data = $this->check($r, [
            'name' => 'required|string|max:120', 'email' => 'required|email|max:190', 'country' => 'nullable|string|max:80',
            'rating' => 'required|integer|between:1,5', 'title' => 'nullable|string|max:200', 'body' => 'required|string|min:20|max:3000',
            'tour_id' => 'nullable|integer', 'travel_month' => 'nullable|string|max:20', 'consent' => 'accepted',
        ]);
        Review::query()->create([
            'tour_id' => ! empty($data['tour_id']) && Tour::query()->public()->whereKey($data['tour_id'])->exists() ? (int) $data['tour_id'] : null,
            'name' => $data['name'], 'email' => mb_strtolower($data['email']), 'country' => $data['country'] ?? null,
            'rating' => (int) $data['rating'], 'title' => $data['title'] ?? null, 'body' => $data['body'],
            'travel_month' => $data['travel_month'] ?? null, 'status' => 'pending',
        ]);

        return redirect()->route('reviews')->with('success', 'Vielen Dank für Ihre Bewertung! Sie wird nach einer kurzen Prüfung veröffentlicht.');
    }
}
