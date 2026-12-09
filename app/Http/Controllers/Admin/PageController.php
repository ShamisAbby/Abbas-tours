<?php

namespace App\Http\Controllers\Admin;

use App\Models\Page;
use App\Services\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PageController extends AdminController
{
    /** Slugs used by built-in routes, so CMS pages cannot shadow them. */
    private const RESERVED = ['admin', 'ausfluege', 'safaris', 'spirituelle-reisen', 'touren', 'kategorie', 'reiseziele', 'blog', 'bewertungen', 'haeufige-fragen', 'kontakt', 'angebot', 'buchen', 'buchung', 'api', 'a', 'up', 'sitemap-xml', 'robots-txt', 'assets', 'uploads'];

    public function index(): View
    {
        return view('admin.pages.index', ['title' => 'Pages', 'rows' => Page::query()->orderByDesc('is_system')->orderBy('title')->get()]);
    }

    public function create(): View
    {
        return view('admin.pages.form', ['title' => 'New page', 'back' => route('admin.pages.index'), 'p' => new Page(['template' => 'default', 'status' => 'draft', 'is_system' => false])]);
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.form', ['title' => 'Edit page: '.$page->title, 'back' => route('admin.pages.index'), 'p' => $page]);
    }

    private function save(Request $r, Page $page): RedirectResponse
    {
        $isNew = ! $page->exists;
        $d = $this->check($r, ['title' => 'required|string|max:200', 'slug' => ['nullable', 'string', 'max:200', self::SLUG], 'template' => 'required|in:default,about,legal', 'intro' => 'nullable|string|max:500', 'status' => 'required|in:draft,published', 'seo_title' => 'nullable|string|max:190', 'seo_description' => 'nullable|string|max:300']);
        $slug = $page->is_system ? $page->slug : (($d['slug'] ?? '') ?: slugify($d['title']));
        if (in_array($slug, self::RESERVED, true)) {
            $this->fail($r, 'slug', 'This URL is used by the website itself. Choose another one.');
        }
        $old = $page->slug;
        $page->fill([
            'title' => $d['title'], 'slug' => $this->uniqueSlug(Page::class, $slug, $page->id), 'template' => $d['template'], 'intro' => $d['intro'] ?? null,
            'content' => (string) $r->input('content', ''), 'hero_image' => (string) $r->input('hero_image', '') ?: null, 'team_image' => (string) $r->input('team_image', '') ?: null,
            'status' => $page->is_system ? 'published' : $d['status'], 'seo_title' => $d['seo_title'] ?? null, 'seo_description' => $d['seo_description'] ?? null,
        ])->save();
        if (! $isNew) {
            $this->slugChanged('', $old, $page->slug);
        }
        Cache::forget('sitemap.xml');
        Cache::forget('llms.txt');
        Activity::log('page.'.($isNew ? 'created' : 'updated'), ($isNew ? 'Created' : 'Updated').' page "'.$page->title.'" ('.$page->status.')', 'page', $page->id);

        return $this->ok('admin.pages.edit', 'Page saved.', $page);
    }

    public function store(Request $r): RedirectResponse
    {
        return $this->save($r, new Page);
    }

    public function update(Request $r, Page $page): RedirectResponse
    {
        return $this->save($r, $page);
    }

    public function destroy(Page $page): RedirectResponse
    {
        if ($page->is_system) {
            return back()->with('error', 'Built-in pages (About, legal pages, homepage) cannot be deleted.');
        }
        $page->delete();
        Cache::forget('sitemap.xml');
        Cache::forget('llms.txt');
        Activity::log('page.deleted', 'Deleted page "'.$page->title.'"', 'page', $page->id);

        return $this->ok('admin.pages.index', 'Page deleted.');
    }
}
