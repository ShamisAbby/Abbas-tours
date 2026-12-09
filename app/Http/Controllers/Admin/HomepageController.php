<?php

namespace App\Http\Controllers\Admin;

use App\Models\HomeSection;
use App\Models\Tour;
use App\Services\Activity;
use App\Services\Content;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomepageController extends AdminController
{
    /** Which optional fields each section uses (for a focused editor). */
    public const FIELDS = [
        'hero' => ['eyebrow', 'title', 'subtitle', 'image', 'button', 'tours', 'hero'],
        'search' => ['eyebrow', 'title'],
        'about' => ['eyebrow', 'title', 'body', 'image', 'image_2', 'button', 'checks'],
        'categories' => ['eyebrow', 'title', 'subtitle'],
        'featured_zanzibar' => ['eyebrow', 'title', 'subtitle', 'button', 'tours'],
        'featured_safaris' => ['eyebrow', 'title', 'subtitle', 'button', 'tours'],
        'why_us' => ['eyebrow', 'title', 'subtitle', 'image', 'image_2', 'items'],
        'destinations' => ['eyebrow', 'title', 'subtitle', 'button'],
        'how_it_works' => ['eyebrow', 'title', 'subtitle', 'steps'],
        'reviews' => ['eyebrow', 'title'],
        'blog' => ['eyebrow', 'title', 'subtitle', 'button'],
    ];

    public function index(): View
    {
        return view('admin.homepage.index', ['title' => 'Homepage', 'sections' => Content::homeSections(false)]);
    }

    public function order(Request $r): RedirectResponse
    {
        $visible = array_map('strval', (array) $r->input('visible', []));
        foreach ((array) $r->input('order', []) as $i => $id) {
            HomeSection::query()->whereKey((int) $id)->update(['sort_order' => (int) $i, 'is_visible' => in_array((string) $id, $visible, true)]);
        }
        Activity::log('homepage.order', 'Changed homepage section order/visibility');

        return $this->ok('admin.homepage.index', 'Homepage layout saved.');
    }

    public function edit(HomeSection $section): View
    {
        return view('admin.homepage.edit', [
            'title' => 'Homepage: '.$section->label, 'back' => route('admin.homepage.index'), 's' => $section,
            'fields' => self::FIELDS[$section->section_key] ?? ['eyebrow', 'title', 'subtitle'],
            'tours' => Tour::query()->orderBy('tour_type')->orderBy('title')->get(['id', 'title', 'tour_type', 'status', 'verified_at']),
        ]);
    }

    public function update(Request $r, HomeSection $section): RedirectResponse
    {
        $d = $this->check($r, ['eyebrow' => 'nullable|string|max:150', 'title' => 'nullable|string|max:250', 'subtitle' => 'nullable|string|max:1000', 'button_label' => 'nullable|string|max:100', 'button_url' => 'nullable|string|max:255']);
        $data = (array) $section->data;
        $fields = self::FIELDS[$section->section_key] ?? [];
        if (in_array('tours', $fields, true)) {
            $data['tour_ids'] = array_values(array_filter(array_map('intval', (array) $r->input('tour_ids', []))));
        }
        if (in_array('hero', $fields, true)) {
            $data['secondary_label'] = mb_substr((string) $r->input('secondary_label', ''), 0, 80);
            unset($data['show_badge']);
            $data['slides'] = array_slice(array_values(array_filter(array_map(
                fn ($i) => ['path' => mb_substr((string) ($i['path'] ?? ''), 0, 255), 'alt' => ''],
                array_filter((array) $r->input('slides', []), 'is_array')
            ), fn ($i) => $i['path'] !== '' && ! str_contains($i['path'], '..'))), 0, 8);
        }
        if (in_array('checks', $fields, true)) {
            $data['checks'] = array_slice(lines_to_array((string) $r->input('checks', '')), 0, 6);
        }
        if (in_array('image', $fields, true)) {
            $data['image_alt'] = mb_substr((string) $r->input('image_alt', ''), 0, 200);
            $data['image_2_alt'] = mb_substr((string) $r->input('image_2_alt', ''), 0, 200);
        }
        if (in_array('items', $fields, true)) {
            $data['items'] = array_values(array_map(fn ($i) => ['icon' => preg_replace('/[^a-z\-]/', '', (string) ($i['icon'] ?? 'check')), 'title' => mb_substr((string) ($i['title'] ?? ''), 0, 120), 'text' => mb_substr((string) ($i['text'] ?? ''), 0, 400)], array_filter((array) $r->input('items', []), fn ($i) => trim((string) ($i['title'] ?? '')) !== '')));
        }
        if (in_array('steps', $fields, true)) {
            $data['steps'] = array_values(array_map(fn ($i) => ['title' => mb_substr((string) ($i['title'] ?? ''), 0, 120), 'text' => mb_substr((string) ($i['text'] ?? ''), 0, 400)], array_filter((array) $r->input('steps', []), fn ($i) => trim((string) ($i['title'] ?? '')) !== '')));
        }
        $section->update([
            'eyebrow' => $d['eyebrow'] ?? null, 'title' => $d['title'] ?? null, 'subtitle' => $d['subtitle'] ?? null,
            'body' => in_array('body', $fields, true) ? (string) $r->input('body', '') : $section->body,
            'image' => (string) $r->input('image', (string) $section->image) ?: null, 'image_2' => (string) $r->input('image_2', (string) $section->image_2) ?: null,
            'button_label' => $d['button_label'] ?? null, 'button_url' => $d['button_url'] ?? null,
            'data' => $data, 'is_visible' => $r->boolean('is_visible'),
        ]);
        Activity::log('homepage.updated', 'Updated homepage section "'.$section->label.'"', 'home_section', $section->id);

        return $this->ok('admin.homepage.edit', 'Section saved.', $section);
    }
}
