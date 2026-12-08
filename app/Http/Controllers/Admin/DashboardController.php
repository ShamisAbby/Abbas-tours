<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\BlogPost;
use App\Models\Booking;
use App\Models\EmailLog;
use App\Models\Inquiry;
use App\Models\Pageview;
use App\Models\Review;
use App\Models\Tour;
use App\Services\Analytics;
use App\Services\Bookings;
use App\Services\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends AdminController
{
    public function index(): View
    {
        $counts = Bookings::counts();
        $today = now()->toDateString();
        [$from, $to] = Analytics::range('30d');
        $upcoming = Booking::query()->where('status', 'confirmed')->whereDate('travel_date', '>=', $today);

        return view('admin.dashboard', [
            'title' => 'Dashboard',
            'counts' => $counts,
            'totalBookings' => array_sum($counts),
            'pendingBookings' => $counts['received'] + $counts['under_review'],
            'upcomingCount' => (clone $upcoming)->count(),
            'newMessages' => Inquiry::query()->where('status', 'new')->count(),
            'publishedTours' => Tour::query()->public()->count(),
            'unverifiedTours' => Tour::query()->whereNull('verified_at')->count(),
            'publishedPosts' => BlogPost::query()->live()->count(),
            'visitors30' => (int) (DB::selectOne('SELECT COUNT(*) AS n FROM (SELECT DISTINCT day, visitor_hash FROM analytics_pageviews WHERE day BETWEEN ? AND ?) x', [$from, $to])->n ?? 0),
            'visitorsToday' => Pageview::query()->where('day', $today)->distinct()->count('visitor_hash'),
            'online' => Analytics::onlineNow(),
            'pending' => Booking::query()->whereIn('status', ['received', 'under_review'])->latest()->limit(6)->get(),
            'upcoming' => $upcoming->orderBy('travel_date')->limit(6)->get(),
            'inquiries' => Inquiry::query()->latest()->limit(6)->get(),
            'activity' => ActivityLog::query()->orderByDesc('id')->limit(8)->get(),
            'countries' => Analytics::countries($from, $to),
            'series' => Analytics::report(now()->subDays(13)->toDateString(), $today)['series'],
            'missing' => $this->me()->isSuper() ? Settings::missingSetup() : [],
            'failedEmails' => EmailLog::query()->where('status', 'failed')->where('created_at', '>=', now()->subDays(7))->count(),
            'pendingReviews' => Review::query()->where('status', 'pending')->count(),
        ]);
    }
}
