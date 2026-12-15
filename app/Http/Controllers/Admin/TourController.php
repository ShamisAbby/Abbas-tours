<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Tour;
use App\Services\Activity;
use App\Services\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TourController extends AdminController
{
    public function index(Request $r): View
    {
        $filter = (string) $r->query('filter', '');
        $q = trim((string) $r->query('q', ''));
        $rows = Tour::query()->with('category:id,name')->withCount(['tiers as tier_count', 'reviews'])
            ->selectSub(DB::table('bookings')->selectRaw('COUNT(*)')->whereColumn('bookings.tour_id', 'tours.id'), 'booking_count')
            ->addSelect('tours.*')
            ->when($filter === 'published', fn ($w) => $w->public())
            ->when($filter === 'draft', fn ($w) => $w->where('status', 'draft'))
            ->when($filter === 'unverified', fn ($w) => $w->whereNull('verified_at'))
            ->when($filter === 'featured', fn ($w) => $w->where('is_featured', true))
            ->when(in_array($r->query('type'), ['excursion', 'safari'], true), fn ($w) => $w->where('tour_type', $r->query('type')))
            ->when((int) $r->query('category'), fn ($w, $c) => $w->where('category_id', $c))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('title', 'like', "%$q%")->orWhere('slug', 'like', "%$q%")))
            ->orderBy('tour_type')->orderBy('sort_order')->orderBy('title')
            ->paginate(30)->withQueryString();

        $counts = ['' => Tour::query()->count(), 'published' => Tour::query()->public()->count(), 'draft' => Tour::query()->where('status', 'draft')->count(), 'unverified' => Tour::query()->whereNull('verified_at')->count(), 'featured' => Tour::query()->where('is_featured', true)->count()];

        return view('admin.tours.index', ['title' => 'Tours & safaris', 'counts' => $counts, 'rows' => $rows, 'filter' => $filter, 'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])]);
    }

    public function create(Request $r): View
    {
        $tour = new Tour([
            'region' => 'zanzibar', 'tour_type' => $r->query('type') === 'safari' ? 'safari' : 'excursion',
            'pricing_mode' => 'on_request', 'tier_price_type' => 'per_person', 'min_participants' => 1, 'max_participants' => 15,
            'status' => 'draft', 'checklist' => [], 'is_featured' => false, 'featured_order' => 0, 'sort_order' => 0,
        ]);

        return $this->form($tour);
    }

    public function edit(Tour $tour): View
    {
        $tour->load(['images', 'itinerary', 'faqs', 'options', 'tiers', 'related:id']);

        return $this->form($tour);
    }

    private function form(Tour $tour): View
    {
        $exists = $tour->exists;

        return view('admin.tours.form', [
            'title' => $exists ? 'Edit: '.$tour->title : 'New tour', 'back' => route('admin.tours.index'),
            'tour' => $tour,
            'images' => $exists ? $tour->images->map(fn ($i) => ['path' => $i->path, 'alt' => $i->alt, 'thumb' => media_variant($i->path, 'thumb')])->all() : [],
            'itinerary' => $exists ? $tour->itinerary->map->only(['day_number', 'title', 'description'])->all() : [],
            'faqs' => $exists ? $tour->faqs->map->only(['question', 'answer'])->all() : [],
            'options' => $exists ? $tour->options->map(fn ($o) => ['id' => $o->id, 'name' => $o->name, 'description' => $o->description, 'price' => (float) $o->price, 'price_type' => $o->price_type, 'is_active' => (bool) $o->is_active])->all() : [],
            'tiers' => $exists ? $tour->tiers->map(fn ($t) => ['min_people' => $t->min_people, 'max_people' => $t->max_people, 'price' => (float) $t->price])->all() : [],
            'related' => $exists ? $tour->related->pluck('id')->map(fn ($i) => (int) $i)->all() : [],
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'region']),
            'destinations' => Destination::query()->orderBy('region')->orderBy('name')->get(['id', 'name', 'region']),
            'allTours' => Tour::query()->when($exists, fn ($q) => $q->whereKeyNot($tour->id))->orderBy('title')->get(['id', 'title']),
            'checks' => $tour->autoChecks(),
            'bookingCount' => $exists ? DB::table('bookings')->where('tour_id', $tour->id)->count() : 0,
        ]);
    }

    public function store(Request $r): RedirectResponse
    {
        return $this->save($r, new Tour);
    }

    public function update(Request $r, Tour $tour): RedirectResponse
    {
        return $this->save($r, $tour);
    }

    private function save(Request $r, Tour $tour): RedirectResponse
    {
        $isNew = ! $tour->exists;
        $d = $this->check($r, [
            'title' => 'required|string|max:200', 'slug' => ['nullable', 'string', 'max:200', self::SLUG], 'summary' => 'nullable|string|max:500',
            'region' => 'required|in:zanzibar,tanzania,both', 'tour_type' => 'required|in:excursion,safari',
            'pricing_mode' => 'required|in:on_request,per_person,group_tiers', 'tier_price_type' => 'required|in:per_person,per_group',
            'base_price' => 'nullable|numeric|min:0', 'min_participants' => 'required|integer|between:1,99', 'max_participants' => 'required|integer|between:1,99|gte:min_participants',
            'duration' => 'nullable|string|max:100', 'seo_title' => 'nullable|string|max:190', 'seo_description' => 'nullable|string|max:300', 'status' => 'required|in:draft,published',
            'featured_order' => 'nullable|integer', 'sort_order' => 'nullable|integer',
            'category_id' => 'nullable|integer|exists:categories,id', 'destination_id' => 'nullable|integer|exists:destinations,id',
        ], ['max_participants.gte' => 'Maximum must be greater than or equal to the minimum.']);
        $tiers = $this->cleanTiers($r);
        if ($d['pricing_mode'] === 'per_person' && (float) ($d['base_price'] ?? 0) <= 0) {
            $this->fail($r, 'base_price', 'Enter the price per person, or choose "Price on request".');
        }
        $images = array_values(array_filter((array) $r->input('images', []), fn ($i) => ! empty($i['path'])));
        $oldSlug = $tour->slug;
        $wasVerified = $tour->verified_at !== null;

        $tour->fill([
            'title' => $d['title'], 'slug' => $this->uniqueSlug(Tour::class, ($d['slug'] ?? '') ?: slugify($d['title']), $tour->id),
            'region' => $d['region'], 'tour_type' => $d['tour_type'],
            'category_id' => $d['category_id'] ?? null ?: null, 'destination_id' => $d['destination_id'] ?? null ?: null,
            'summary' => $d['summary'] ?? null, 'description' => (string) $r->input('description', ''),
            'highlights' => (string) $r->input('highlights', ''), 'duration' => $d['duration'] ?? null,
            'departure_info' => (string) $r->input('departure_info', ''), 'included' => (string) $r->input('included', ''),
            'excluded' => (string) $r->input('excluded', ''), 'practical_info' => (string) $r->input('practical_info', ''),
            'pricing_mode' => $d['pricing_mode'], 'base_price' => isset($d['base_price']) && $d['base_price'] !== '' ? round((float) $d['base_price'], 2) : null,
            'tier_price_type' => $d['tier_price_type'], 'price_notes' => (string) $r->input('price_notes', ''),
            'min_participants' => (int) $d['min_participants'], 'max_participants' => (int) $d['max_participants'],
            'is_featured' => $r->boolean('is_featured'), 'featured_order' => (int) ($d['featured_order'] ?? 0),
            'image' => (string) $r->input('image', '') ?: ($images[0]['path'] ?? null),
            'seo_title' => $d['seo_title'] ?? null, 'seo_description' => $d['seo_description'] ?? null,
            'admin_notes' => (string) $r->input('admin_notes', ''), 'sort_order' => (int) ($d['sort_order'] ?? 0),
            'checklist' => array_intersect_key(array_map(fn ($v) => (bool) $v, (array) $r->input('checklist', [])), Tour::CHECKLIST),
        ]);

        // Verification uses the submitted (not yet saved) tiers and images.
        $tour->setRelation('tiers', collect($tiers));
        $tour->setRelation('images', collect($images));
        $complete = $tour->checklistComplete();
        $warning = null;
        $tour->status = $d['status'];
        if ($complete) {
            $tour->verified_at ??= now();
            $tour->verified_by ??= $this->me()->id;
        } else {
            $tour->verified_at = null;
            $tour->verified_by = null;
            if ($d['status'] === 'published') {
                $tour->status = 'draft';
                $warning = 'Saved as draft: the tour can only be published after the verification checklist is complete.';
            }
        }
        $tour->unsetRelation('tiers');
        $tour->unsetRelation('images');

        DB::transaction(function () use ($tour, $r, $tiers, $images) {
            $tour->save();
            $id = $tour->id;
            $tour->images()->delete();
            $tour->itinerary()->delete();
            $tour->faqs()->delete();
            $tour->tiers()->delete();
            $tour->related()->detach();
            foreach ($images as $i => $img) {
                $tour->images()->create(['path' => $img['path'], 'alt' => mb_substr((string) ($img['alt'] ?? ''), 0, 250), 'sort_order' => $i]);
            }
            foreach (array_values(array_filter((array) $r->input('itinerary', []), fn ($x) => trim((string) ($x['title'] ?? '')) !== '')) as $i => $day) {
                $tour->itinerary()->create(['day_number' => max(1, (int) ($day['day_number'] ?? $i + 1)), 'title' => mb_substr(trim($day['title']), 0, 200), 'description' => (string) ($day['description'] ?? ''), 'sort_order' => $i]);
            }
            foreach (array_values(array_filter((array) $r->input('faqs', []), fn ($x) => trim((string) ($x['question'] ?? '')) !== '')) as $i => $f) {
                $tour->faqs()->create(['question' => mb_substr(trim($f['question']), 0, 300), 'answer' => (string) ($f['answer'] ?? ''), 'sort_order' => $i]);
            }
            foreach ($tiers as $t) {
                $tour->tiers()->create($t);
            }
            // Options are updated in place so earlier bookings keep matching option ids.
            $keep = [];
            foreach (array_values(array_filter((array) $r->input('options', []), fn ($x) => trim((string) ($x['name'] ?? '')) !== '')) as $i => $o) {
                $data = ['name' => mb_substr(trim($o['name']), 0, 200), 'description' => mb_substr((string) ($o['description'] ?? ''), 0, 500), 'price' => max(0, round((float) str_replace(',', '.', (string) ($o['price'] ?? 0)), 2)), 'price_type' => ($o['price_type'] ?? '') === 'per_booking' ? 'per_booking' : 'per_person', 'is_active' => ! empty($o['is_active']), 'sort_order' => $i];
                $existing = ! empty($o['id']) ? $tour->options()->whereKey((int) $o['id'])->first() : null;
                $keep[] = $existing ? tap($existing)->update($data)->id : $tour->options()->create($data)->id;
            }
            $tour->options()->whereNotIn('id', $keep ?: [0])->delete();
            $related = array_values(array_filter(array_unique(array_map('intval', (array) $r->input('related', []))), fn ($rel) => $rel && $rel !== $id));
            $tour->related()->attach(Tour::query()->whereKey($related)->pluck('id'));
        });

        if (! $isNew) {
            $this->slugChanged('touren', $oldSlug, $tour->slug);
        }
        $this->forget();
        $verb = $isNew ? 'created' : 'updated';
        Activity::log('tour.'.$verb, ucfirst($verb).' tour "'.$tour->title.'"'.($tour->isPublic() ? ' (published)' : ''), 'tour', $tour->id);
        if ($complete && ! $wasVerified) {
            Activity::log('tour.verified', 'Verified tour "'.$tour->title.'"', 'tour', $tour->id);
        }
        $res = redirect()->route('admin.tours.edit', $tour);

        return $warning ? $res->with('warning', $warning) : $res->with('success', 'Tour saved.'.($tour->status === 'published' ? ' It is live on the website.' : ' It is a draft and hidden from the website.'));
    }

    /** Group-size tiers: price > 0, max ≥ min, no overlapping ranges. */
    private function cleanTiers(Request $r): array
    {
        $tiers = [];
        foreach ((array) $r->input('tiers', []) as $t) {
            if (($t['min_people'] ?? '') === '' && ($t['price'] ?? '') === '') {
                continue;
            }
            $min = (int) ($t['min_people'] ?? 0);
            $max = ($t['max_people'] ?? '') === '' || ($t['max_people'] ?? null) === null ? null : (int) $t['max_people'];
            $price = round((float) str_replace(',', '.', (string) ($t['price'] ?? 0)), 2);
            if ($min < 1 || $price <= 0 || ($max !== null && $max < $min)) {
                $this->fail($r, 'tiers', 'Each price tier needs a minimum of at least 1 person, a maximum ≥ minimum (or empty for "and more") and a price above 0.');
            }
            $tiers[] = ['min_people' => $min, 'max_people' => $max, 'price' => $price];
        }
        usort($tiers, fn ($a, $b) => $a['min_people'] <=> $b['min_people']);
        for ($i = 1; $i < count($tiers); $i++) {
            $prevMax = $tiers[$i - 1]['max_people'];
            if ($prevMax === null || $tiers[$i]['min_people'] <= $prevMax) {
                $this->fail($r, 'tiers', 'Price tiers overlap. Example: 1–1, 2–2, 3–3, 4–4, 5–5, 6+ (empty max).');
            }
        }

        return $tiers;
    }

    public function duplicate(Tour $tour): RedirectResponse
    {
        $tour->load(['images', 'itinerary', 'faqs', 'options', 'tiers', 'related:id']);
        $copy = DB::transaction(function () use ($tour) {
            $copy = $tour->replicate(['views']);
            $copy->fill([
                'title' => $tour->title.' (Kopie)', 'slug' => $this->uniqueSlug(Tour::class, $tour->slug.'-kopie'),
                'status' => 'draft', 'verified_at' => null, 'verified_by' => null, 'checklist' => [], 'is_featured' => false, 'views' => 0,
            ])->save();
            foreach (['images', 'itinerary', 'faqs', 'options', 'tiers'] as $rel) {
                foreach ($tour->{$rel} as $row) {
                    $copy->{$rel}()->create($row->replicate(['tour_id'])->toArray());
                }
            }
            $copy->related()->attach($tour->related->pluck('id'));

            return $copy;
        });
        Activity::log('tour.duplicated', 'Duplicated tour "'.$tour->title.'"', 'tour', $copy->id);

        return redirect()->route('admin.tours.edit', $copy)->with('success', 'Tour duplicated as an unverified draft.');
    }

    public function destroy(Tour $tour): RedirectResponse
    {
        $tour->delete(); // bookings keep their tour title snapshot (tour_id set to NULL)
        $this->forget();
        Activity::log('tour.deleted', 'Deleted tour "'.$tour->title.'"', 'tour', $tour->id);

        return $this->ok('admin.tours.index', 'Tour deleted.');
    }

    public function publish(Tour $tour): RedirectResponse
    {
        if ($tour->status === 'published') {
            $tour->update(['status' => 'draft']);
            $msg = 'Tour unpublished. It is hidden from the website.';
            Activity::log('tour.unpublished', 'Unpublished "'.$tour->title.'"', 'tour', $tour->id);
        } else {
            if (! $tour->verified_at) {
                return back()->with('error', 'This tour is not verified yet. Open it and complete the verification checklist first.');
            }
            $tour->update(['status' => 'published']);
            $msg = 'Tour published.';
            Activity::log('tour.published', 'Published "'.$tour->title.'"', 'tour', $tour->id);
        }
        $this->forget();

        return back()->with('success', $msg);
    }

    public function feature(Tour $tour): RedirectResponse
    {
        $tour->update(['is_featured' => ! $tour->is_featured]);
        $this->forget();

        return back()->with('success', $tour->is_featured ? 'Marked as featured.' : 'Removed from featured tours.');
    }

    private function forget(): void
    {
        Catalog::forgetCaches();
        Cache::forget('sitemap.xml');
        Cache::forget('llms.txt');
    }
}
