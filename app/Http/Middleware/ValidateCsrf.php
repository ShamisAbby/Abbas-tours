<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

/** Same CSRF protection, but without the extra XSRF-TOKEN cookie (forms send _token). */
class ValidateCsrf extends ValidateCsrfToken
{
    protected $addHttpCookie = false;

    /** The cookie-free analytics beacon only records an anonymous page view. */
    protected $except = ['a'];
}
