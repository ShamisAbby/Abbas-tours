<?php

namespace App\Http\Controllers\Admin;

use App\Models\MenuItem;
use App\Models\Page;
use App\Services\Activity;
use App\Services\Content;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends AdminController
{
    public function index(): View
    {
        $items = MenuItem::query()->orderBy('location')->orderBy('sort_order')->orderBy('id')->get();
        $menus = [];
        foreach (array_keys(Content::MENU_LOCATIONS) as $loc) {
            $menus[$loc] = $items->where('location', $loc)->whereNull('parent_id')->values()
                ->each(fn ($t) => $t->setRelation('children', $items->where('parent_id', $t->id)->values()));
        }

        return view('admin.menus.index', ['title' => 'Menus', 'menus' => $menus, 'pages' => Page::query()->where('status', 'published')->where('slug', '<>', 'startseite')->orderBy('title')->get(['title', 'slug'])]);
    }

    private function data(Request $r, ?MenuItem $item = null): array
    {
        $d = $this->check($r, ['label' => 'required|string|max:120', 'url' => 'nullable|string|max:255', 'location' => 'required|in:header,footer,footer_legal', 'link_type' => 'required|in:url,tours_dropdown', 'sort_order' => 'nullable|integer']);
        $parent = (int) $r->input('parent_id') ?: null;
        if ($parent && ($parent === $item?->id || ! MenuItem::query()->whereKey($parent)->whereNull('parent_id')->exists())) {
            $parent = null;
        }

        return ['label' => $d['label'], 'url' => trim((string) ($d['url'] ?? '')) ?: null, 'location' => $d['location'], 'link_type' => $d['link_type'], 'parent_id' => $parent, 'sort_order' => (int) ($d['sort_order'] ?? 0), 'new_tab' => $r->boolean('new_tab'), 'is_visible' => $r->boolean('is_visible')];
    }

    public function store(Request $r): RedirectResponse
    {
        $item = MenuItem::query()->create($this->data($r));
        Content::forgetMenus();
        Activity::log('menu.created', 'Added menu item "'.$item->label.'"', 'menu', $item->id);

        return $this->ok('admin.menus.index', 'Menu item added.');
    }

    public function update(Request $r, MenuItem $item): RedirectResponse
    {
        $item->update($this->data($r, $item));
        Content::forgetMenus();
        Activity::log('menu.updated', 'Updated menu item "'.$item->label.'"', 'menu', $item->id);

        return $this->ok('admin.menus.index', 'Menu item saved.');
    }

    public function order(Request $r): JsonResponse
    {
        foreach ((array) $r->input('order', []) as $i => $id) {
            MenuItem::query()->whereKey((int) $id)->update(['sort_order' => (int) $i]);
        }
        Content::forgetMenus();

        return response()->json(['ok' => true]);
    }

    public function destroy(MenuItem $item): RedirectResponse
    {
        $item->delete();
        Content::forgetMenus();
        Activity::log('menu.deleted', 'Deleted menu item "'.$item->label.'"', 'menu', $item->id);

        return $this->ok('admin.menus.index', 'Menu item deleted.');
    }
}
