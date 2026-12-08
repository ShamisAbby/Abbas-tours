<?php

/* CMS pages (Über uns, Impressum, Datenschutz, AGB and custom pages) — registered last. */

use App\Http\Controllers\Site\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('page');
