<?php

namespace App\Http\Controllers\Admin;

use App\Models\Destination;
use App\Services\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DestinationController extends AdminController
{
    public function index(): View
    {
        return view('admin.destinations.index', ['title' => 'Destinations', 'rows' => Destination::query()->withCount('tours as tour_count')->orderBy('region')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.destinations.form', ['title' => 'New destination', 'back' => route('admin.destinations.index'), 'd' => new Destination(['region' => 'zanzibar', 'gallery' => [], 'is_published' => true, 'sort_order' => 0]), 'tours' => collect()]);
    }

    public function edit(Destination $destination): View
    {
        return view('admin.destinations.form', ['title' => 'Edit: '.$destination->name, 'back' => route('admin.destinations.index'), 'd' => $destination, 'tours' => $destination->tours()->orderBy('title')->get(['id', 'title', 'status', 'verified_at'])]);
    }

    private function save(Request $r, Destination $d): RedirectResponse
    {
        $isNew = ! $d->exists;
        $v = $this->check($r, ['name' => 'required|string|max:150', 'slug' => ['nullable', 'string', 'max:160', self::SLUG], 'region' => 'required|in:zanzibar,tanzania', 'summary' => 'nullable|string|max:500', 'sort_order' => 'nullable|integer', 'seo_title' => 'nullable|string|max:190', 'seo_description' => 'nullable|string|max:300']);
        $old = $d->slug;
        $d->fill([
            'name' => $v['name'], 'slug' => $this->uniqueSlug(Destination::class, ($v['slug'] ?? '') ?: slugify($v['name']), $d->id), 'region' => $v['region'],
            'summary' => $v['summary'] ?? null, 'description' => (string) $r->input('description', ''), 'image' => (string) $r->input('image', '') ?: null,
            'gallery' => array_values(array_filter(array_map(fn ($g) => (string) ($g['path'] ?? ''), (array) $r->input('gallery', [])))),
            'is_published' => $r->boolean('is_published'), 'sort_order' => (int) ($v['sort_order'] ?? 0),
            'seo_title' => $v['seo_title'] ?? null, 'seo_description' => $v['seo_description'] ?? null,
        ])->save();
        if (! $isNew) {
            $this->slugChanged('reiseziele', $old, $d->slug);
        }
        Cache::forget('sitemap.xml');
        Cache::forget('llms.txt');
        Activity::log('destination.'.($isNew ? 'created' : 'updated'), ($isNew ? 'Created' : 'Updated').' destination "'.$d->name.'"', 'destination', $d->id);

        return $this->ok('admin.destinations.edit', 'Destination saved.', $d);
    }

    public function store(Request $r): RedirectResponse
    {
        return $this->save($r, new Destination);
    }

    public function update(Request $r, Destination $destination): RedirectResponse
    {
        return $this->save($r, $destination);
    }

    public function destroy(Destination $destination): RedirectResponse
    {
        $destination->delete();
        Cache::forget('sitemap.xml');
        Cache::forget('llms.txt');
        Activity::log('destination.deleted', 'Deleted destination "'.$destination->name.'"', 'destination', $destination->id);

        return $this->ok('admin.destinations.index', 'Destination deleted.');
    }
}
