<?php

/* Admin dashboard (English). Every area is protected by a permission (Admin::PERMISSIONS). */

use App\Http\Controllers\Admin as A;
use App\Http\Middleware\AdminLocale;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(AdminLocale::class)->group(function () {
    // Authentication
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [A\AuthController::class, 'loginForm'])->name('login');
        Route::post('/login', [A\AuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.attempt');
        Route::get('/forgot-password', [A\AuthController::class, 'forgotForm'])->name('password.request');
        Route::post('/forgot-password', [A\AuthController::class, 'forgot'])->middleware('throttle:admin-login')->name('password.email');
        Route::get('/reset-password/{token}', [A\AuthController::class, 'resetForm'])->name('password.reset');
        Route::post('/reset-password/{token}', [A\AuthController::class, 'reset'])->middleware('throttle:admin-login')->name('password.update');
    });

    Route::middleware(['auth:admin', 'auth.session', 'admin.can'])->group(function () {
        Route::post('/logout', [A\AuthController::class, 'logout'])->name('logout');
        Route::get('/', [A\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [A\ProfileController::class, 'edit'])->name('profile');
        Route::post('/profile', [A\ProfileController::class, 'update'])->name('profile.update');

        Route::prefix('bookings')->name('bookings.')->middleware('admin.can:bookings')->controller(A\BookingController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{booking}', 'show')->name('show');
            Route::post('/{booking}/status', 'status')->name('status');
            Route::post('/{booking}/message', 'message')->name('message');
            Route::post('/{booking}/resend', 'resend')->name('resend');
            Route::post('/{booking}/notes', 'notes')->name('notes');
            Route::get('/{booking}/pdf', 'pdf')->name('pdf');
        });

        Route::prefix('inquiries')->name('inquiries.')->middleware('admin.can:inquiries')->controller(A\InquiryController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{inquiry}', 'show')->name('show');
            Route::post('/{inquiry}/reply', 'reply')->name('reply');
            Route::post('/{inquiry}/status', 'status')->name('status');
            Route::post('/{inquiry}/delete', 'destroy')->name('destroy');
        });

        Route::prefix('newsletter')->name('subscribers.')->middleware('admin.can:inquiries')->controller(A\SubscriberController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/export', 'export')->name('export');
            Route::post('/{subscriber}/delete', 'destroy')->name('destroy');
        });

        Route::prefix('reviews')->name('reviews.')->middleware('admin.can:reviews')->controller(A\ReviewController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/{review}', 'update')->name('update');
            Route::post('/{review}/status', 'status')->name('status');
            Route::post('/{review}/delete', 'destroy')->name('destroy');
        });

        Route::middleware('admin.can:tours')->group(function () {
            Route::controller(A\TourController::class)->prefix('tours')->name('tours.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{tour}/edit', 'edit')->name('edit');
                Route::post('/{tour}', 'update')->name('update');
                Route::post('/{tour}/duplicate', 'duplicate')->name('duplicate');
                Route::post('/{tour}/delete', 'destroy')->name('destroy');
                Route::post('/{tour}/publish', 'publish')->name('publish');
                Route::post('/{tour}/feature', 'feature')->name('feature');
            });
            Route::controller(A\CategoryController::class)->prefix('categories')->name('categories.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::post('/{category}', 'update')->name('update');
                Route::post('/{category}/delete', 'destroy')->name('destroy');
            });
            Route::controller(A\DestinationController::class)->prefix('destinations')->name('destinations.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{destination}/edit', 'edit')->name('edit');
                Route::post('/{destination}', 'update')->name('update');
                Route::post('/{destination}/delete', 'destroy')->name('destroy');
            });
            Route::controller(A\FaqController::class)->prefix('faqs')->name('faqs.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::post('/{faq}', 'update')->name('update');
                Route::post('/{faq}/delete', 'destroy')->name('destroy');
            });
        });

        Route::prefix('blog')->name('blog.')->middleware('admin.can:blog')->controller(A\BlogController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/taxonomy', 'taxonomy')->name('taxonomy');
            Route::post('/taxonomy', 'saveTaxonomy')->name('taxonomy.save');
            Route::get('/{post}/edit', 'edit')->name('edit');
            Route::get('/{post}/preview', 'preview')->name('preview');
            Route::post('/{post}', 'update')->name('update');
            Route::post('/{post}/delete', 'destroy')->name('destroy');
        });

        Route::middleware('admin.can:content')->group(function () {
            Route::controller(A\HomepageController::class)->prefix('homepage')->name('homepage.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/order', 'order')->name('order');
                Route::get('/{section}', 'edit')->name('edit');
                Route::post('/{section}', 'update')->name('update');
            });
            Route::controller(A\PageController::class)->prefix('pages')->name('pages.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{page}/edit', 'edit')->name('edit');
                Route::post('/{page}', 'update')->name('update');
                Route::post('/{page}/delete', 'destroy')->name('destroy');
            });
            Route::controller(A\MenuController::class)->prefix('menus')->name('menus.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::post('/order', 'order')->name('order');
                Route::post('/{item}', 'update')->name('update');
                Route::post('/{item}/delete', 'destroy')->name('destroy');
            });
            Route::controller(A\RedirectController::class)->prefix('redirects')->name('redirects.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::post('/{redirect}/delete', 'destroy')->name('destroy');
            });
        });

        Route::prefix('media')->name('media.')->middleware('admin.can:media')->controller(A\MediaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/picker', 'picker')->name('picker');
            Route::post('/upload', 'upload')->name('upload');
            Route::post('/{media}', 'update')->name('update');
            Route::post('/{media}/delete', 'destroy')->name('destroy');
        });

        Route::get('/analytics', [A\AnalyticsController::class, 'index'])->middleware('admin.can:analytics')->name('analytics');
        Route::get('/email-logs', [A\EmailLogController::class, 'index'])->middleware('admin.can:email_logs')->name('email-logs');

        // Super Admin only
        Route::middleware('admin.can:settings')->controller(A\SettingsController::class)->group(function () {
            Route::get('/settings', 'edit')->name('settings');
            Route::post('/settings', 'update')->name('settings.update');
            Route::post('/settings/test-email', 'testEmail')->name('settings.test-email');
        });
        Route::prefix('users')->name('users.')->middleware('admin.can:users')->controller(A\UserController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{user}/edit', 'edit')->name('edit');
            Route::post('/{user}', 'update')->name('update');
            Route::post('/{user}/delete', 'destroy')->name('destroy');
        });
        Route::get('/activity', [A\SystemController::class, 'activity'])->middleware('admin.can:activity')->name('activity');
        Route::prefix('system')->name('system.')->middleware('admin.can:system')->controller(A\SystemController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/maintenance', 'maintenance')->name('maintenance');
            Route::post('/cache', 'clearCache')->name('cache');
            Route::post('/backup', 'backup')->name('backup');
            Route::get('/backup/{file}', 'download')->name('backup.download');
            Route::post('/backup/{file}/delete', 'deleteBackup')->name('backup.delete');
        });
    });
});
