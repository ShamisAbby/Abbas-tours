<?php

namespace App\Http\Controllers\Admin;

use App\Models\Redirect;
use App\Services\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RedirectController extends AdminController
{
    public function index(): View
    {
        return view('admin.redirects.index', ['title' => 'Redirects', 'rows' => Redirect::query()->latest()->get()]);
    }

    public function store(Request $r): RedirectResponse
    {
        $d = $this->check($r, ['from_path' => 'required|string|max:255', 'to_path' => 'required|string|max:255', 'status_code' => 'required|in:301,302']);
        $from = '/'.trim((string) parse_url($d['from_path'], PHP_URL_PATH), '/');
        $to = preg_match('#^https?://#', $d['to_path']) ? $d['to_path'] : '/'.ltrim($d['to_path'], '/');
        if ($from === '/' || $from === $to) {
            return back()->withInput()->with('error', 'The old and new address must be different and the old one cannot be the homepage.');
        }
        $x = Redirect::query()->updateOrCreate(['from_path' => $from], ['to_path' => $to, 'status_code' => (int) $d['status_code']]);
        Activity::log('redirect.created', "Redirect $from → $to", 'redirect', $x->id);

        return $this->ok('admin.redirects.index', 'Redirect saved.');
    }

    public function destroy(Redirect $redirect): RedirectResponse
    {
        $redirect->delete();
        Activity::log('redirect.deleted', 'Deleted redirect '.$redirect->from_path, 'redirect', $redirect->id);

        return $this->ok('admin.redirects.index', 'Redirect deleted.');
    }
}
