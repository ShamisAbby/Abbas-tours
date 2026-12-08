<?php

namespace App\Http\Controllers\Admin;

use App\Services\Analytics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends AdminController
{
    public function index(Request $r): View
    {
        $key = (string) $r->query('range', '7d');
        [$from, $to, $label] = Analytics::range($key, $r->query('from'), $r->query('to'));

        return view('admin.analytics.index', [
            'title' => 'Analytics', 'range' => $key, 'from' => $from, 'to' => $to, 'label' => $label,
            'report' => Analytics::report($from, $to), 'online' => Analytics::onlineNow(),
        ]);
    }
}
