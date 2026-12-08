<?php

return [
    // Redirect all http:// requests to https:// (enable once SSL works on the domain).
    'force_https' => (bool) env('FORCE_HTTPS', false),

    'uploads' => [
        'max_mb' => (int) env('UPLOAD_MAX_MB', 12),
        'max_width' => 2400,
        'medium_width' => 1280,
        'thumb_width' => 640,
    ],

    // Public routes that need a session (forms). All other public pages are served
    // without any cookie, so normal browsing stays cookie-free.
    'session_routes' => ['contact', 'contact.*', 'reviews', 'booking.*', 'status.*', 'quote.*', 'csrf', 'reviews.store'],

    'per_page' => ['tours' => 9, 'blog' => 9, 'admin' => 25],
];
