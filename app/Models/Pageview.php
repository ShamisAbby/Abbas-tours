<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pageview extends Model
{
    protected $table = 'analytics_pageviews';

    protected $guarded = ['id'];
}
