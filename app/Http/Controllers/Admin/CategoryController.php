<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Services\Activity;
use App\Services\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class CategoryController extends AdminController
{
    public function index(): View
    {
        return view('admin.categories.index', ['title' => 'Categories', 'rows' => Category::query()->withCount('tours as tour_count')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    private function data(Request $r, ?int $id): array
    {
        $d = $this->check($r, ['name' => 'required|string|max:150', 'slug' => ['nullable', 'string', 'max:160', self::SLUG], 'region' => 'required|in:zanzibar,tanzania,both', 'description' => 'nullable|string|max:2000', 'sort_order' => 'nullable|integer', 'seo_title' => 'nullable|string|max:190', 'seo_description' => 'nullable|string|max:300', 'image' => 'nullable|string|max:255']);

        return [
            'name' => $d['name'], 'slug' => $this->uniqueSlug(Category::class, ($d['slug'] ?? '') ?: slugify($d['name']), $id), 'region' => $d['region'],
            'description' => $d['description'] ?? null, 'sort_order' => (int) ($d['sort_order'] ?? 0), 'is_visible' => $r->boolean('is_visible'),
            'seo_title' => $d['seo_title'] ?? null, 'seo_description' => $d['seo_description'] ?? null, 'image' => ($d['image'] ?? null) ?: null,
        ];
    }

    public function store(Request $r): RedirectResponse
    {
        $c = Category::query()->create($this->data($r, null));
        $this->forget();
        Activity::log('category.created', 'Created category "'.$c->name.'"', 'category', $c->id);

        return $this->ok('admin.categories.index', 'Category created.');
    }

    public function update(Request $r, Category $category): RedirectResponse
    {
        $old = $category->slug;
        $category->update($this->data($r, $category->id));
        $this->slugChanged('kategorie', $old, $category->slug);
        $this->forget();
        Activity::log('category.updated', 'Updated category "'.$category->name.'"', 'category', $category->id);

        return $this->ok('admin.categories.index', 'Category saved.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();
        $this->forget();
        Activity::log('category.deleted', 'Deleted category "'.$category->name.'"', 'category', $category->id);

        return $this->ok('admin.categories.index', 'Category deleted. Its tours now have no category.');
    }

    private function forget(): void
    {
        Catalog::forgetCaches();
        Cache::forget('sitemap.xml');
        Cache::forget('llms.txt');
    }
}
