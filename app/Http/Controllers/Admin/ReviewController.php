<?php

namespace App\Http\Controllers\Admin;

use App\Models\Review;
use App\Models\Tour;
use App\Services\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends AdminController
{
    public function index(Request $r): View
    {
        $status = (string) $r->query('status', 'pending');
        $rows = Review::query()->with('tour:id,title')
            ->when(isset(Review::STATUSES[$status]), fn ($w) => $w->where('status', $status))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.reviews.index', [
            'title' => 'Reviews', 'rows' => $rows, 'status' => $status,
            'counts' => Review::query()->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status')->all(),
            'tours' => Tour::query()->orderBy('title')->get(['id', 'title']),
        ]);
    }

    private function data(Request $r): array
    {
        $d = $this->check($r, ['name' => 'required|string|max:120', 'country' => 'nullable|string|max:80', 'rating' => 'required|integer|between:1,5', 'title' => 'nullable|string|max:200', 'body' => 'required|string|max:3000', 'tour_id' => 'nullable|integer|exists:tours,id', 'travel_month' => 'nullable|string|max:20']);
        $d['tour_id'] = ! empty($d['tour_id']) ? (int) $d['tour_id'] : null;
        $d['rating'] = (int) $d['rating'];

        return $d;
    }

    /** Manually add a review a real customer sent by other means (e.g. email). Starts as pending. */
    public function store(Request $r): RedirectResponse
    {
        $d = $this->data($r);
        $review = Review::query()->create($d + ['status' => 'pending']);
        Activity::log('review.created', 'Added review by '.$d['name'].' (pending approval)', 'review', $review->id);

        return $this->ok('admin.reviews.index', 'Review added. Approve it to publish it.', ['status' => 'pending']);
    }

    public function update(Request $r, Review $review): RedirectResponse
    {
        $d = $this->data($r);
        $review->update($d);
        Activity::log('review.updated', 'Edited review by '.$d['name'], 'review', $review->id);

        return back()->with('success', 'Review saved.');
    }

    public function status(Request $r, Review $review): RedirectResponse
    {
        $to = (string) $r->input('status');
        if (! isset(Review::STATUSES[$to])) {
            return back()->with('error', 'Invalid status.');
        }
        $review->update(['status' => $to, 'approved_at' => $to === 'approved' ? now() : null]);
        Activity::log('review.'.$to, ucfirst($to).' review by '.$review->name, 'review', $review->id);

        return back()->with('success', 'Review '.$to.'.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();
        Activity::log('review.deleted', 'Deleted review by '.$review->name, 'review', $review->id);

        return back()->with('success', 'Review deleted.');
    }
}
