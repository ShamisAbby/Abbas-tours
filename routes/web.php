<?php

/*
| Public website (German URLs). Normal pages are served without cookies; only the routes
| listed in config('site.session_routes') start a session (forms and booking flow).
*/

use App\Http\Controllers\Site\BlogController;
use App\Http\Controllers\Site\BookingController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\InquiryController;
use App\Http\Controllers\Site\NewsletterController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\SystemController;
use App\Http\Controllers\Site\TourController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Catalogue
Route::get('/ausfluege', [TourController::class, 'excursions'])->name('tours.excursions');
Route::get('/safaris', [TourController::class, 'safaris'])->name('tours.safaris');
Route::get('/spirituelle-reisen', [TourController::class, 'spiritual'])->name('tours.spiritual');
Route::get('/touren', [TourController::class, 'all'])->name('tours.index');
Route::get('/touren/{slug}', [TourController::class, 'show'])->name('tours.show');
Route::get('/kategorie/{slug}', [TourController::class, 'category'])->name('tours.category');
Route::get('/reiseziele', [TourController::class, 'destinations'])->name('destinations.index');
Route::get('/reiseziele/{slug}', [TourController::class, 'destination'])->name('destinations.show');

// Blog
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/kategorie/{slug}', [BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

// Reviews, FAQ, contact, quote requests
Route::get('/bewertungen', [PageController::class, 'reviews'])->name('reviews');
Route::post('/bewertungen', [PageController::class, 'submitReview'])->name('reviews.store')->middleware('throttle:public-forms');
Route::get('/haeufige-fragen', [PageController::class, 'faq'])->name('faq');
Route::get('/kontakt', [InquiryController::class, 'contact'])->name('contact');
Route::post('/kontakt', [InquiryController::class, 'submitContact'])->name('contact.store')->middleware('throttle:public-forms');
Route::post('/angebot', [InquiryController::class, 'submitQuote'])->name('quote.store')->middleware('throttle:public-forms');

// Newsletter (double opt-in)
Route::post('/newsletter', [NewsletterController::class, 'subscribe'])->name('newsletter.subscribe')->middleware('throttle:public-forms');
Route::get('/newsletter/bestaetigen/{token}', [NewsletterController::class, 'confirm'])->name('newsletter.confirm');
Route::get('/newsletter/abmelden/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');

// Booking wizard and status tracking
Route::get('/buchen', [BookingController::class, 'create'])->name('booking.create');
Route::post('/buchen', [BookingController::class, 'store'])->name('booking.store')->middleware('throttle:bookings');
Route::get('/buchen/danke/{reference}', [BookingController::class, 'thanks'])->name('booking.thanks');
Route::get('/buchung/status', [BookingController::class, 'statusForm'])->name('status.form');
Route::post('/buchung/status', [BookingController::class, 'statusLookup'])->name('status.lookup')->middleware('throttle:status-lookup');
Route::get('/buchung/status/{reference}', [BookingController::class, 'status'])->name('status.show');

// System endpoints
Route::get('/api/csrf', [SystemController::class, 'csrf'])->name('csrf');
Route::post('/a', [SystemController::class, 'beacon'])->name('beacon')->middleware('throttle:beacon');
Route::get('/sitemap.xml', [SystemController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SystemController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [SystemController::class, 'llms'])->name('llms');
