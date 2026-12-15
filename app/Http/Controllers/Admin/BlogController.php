<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Site\BlogController as PublicBlog;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Services\Activity;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BlogController extends AdminController
{
    public function index(Request $r): View
    {
        $status = (string) $r->query('status', '');
        $q = trim((string) $r->query('q', ''));
        $rows = BlogPost::query()->with('category:id,name')
            ->when(isset(BlogPost::STATUSES[$status]), fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('title', 'like', "%$q%")->orWhere('slug', 'like', "%$q%")))
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->paginate($this->perPage())->withQueryString();

        $counts = ['' => BlogPost::query()->count()] + BlogPost::query()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status')->all();

        return view('admin.blog.index', ['title' => 'Blog', 'counts' => $counts, 'rows' => $rows, 'status' => $status]);
    }

    private function formData(): array
    {
        return [
            'categories' => BlogCategory::query()->orderBy('sort_order')->orderBy('name')->get(),
            'allTags' => BlogTag::query()->orderBy('name')->get(),
        ];
    }

    public function create(): View
    {
        $post = new BlogPost(['status' => 'draft', 'is_featured' => false, 'author_name' => $this->me()->name]);

        return view('admin.blog.form', ['title' => 'New article', 'back' => route('admin.blog.index'), 'post' => $post, 'tags' => ''] + $this->formData());
    }

    public function edit(BlogPost $post): View
    {
        return view('admin.blog.form', ['title' => 'Edit article', 'back' => route('admin.blog.index'), 'post' => $post, 'tags' => $post->tags()->orderBy('name')->pluck('name')->implode(', ')] + $this->formData());
    }

    public function store(Request $r): RedirectResponse
    {
        return $this->save($r, new BlogPost);
    }

    public function update(Request $r, BlogPost $post): RedirectResponse
    {
        return $this->save($r, $post);
    }

    private function save(Request $r, BlogPost $post): RedirectResponse
    {
        $isNew = ! $post->exists;
        $d = $this->check($r, ['title' => 'required|string|max:220', 'slug' => ['nullable', 'string', 'max:220', self::SLUG], 'excerpt' => 'nullable|string|max:500', 'status' => 'required|in:draft,published,scheduled', 'publish_at' => 'nullable|date', 'seo_title' => 'nullable|string|max:190', 'seo_description' => 'nullable|string|max:300', 'author_name' => 'nullable|string|max:120', 'image_alt' => 'nullable|string|max:255', 'category_id' => 'nullable|integer|exists:blog_categories,id']);
        $publishedAt = $post->published_at;
        $input = isset($d['publish_at']) && $d['publish_at'] !== '' ? Carbon::parse($d['publish_at']) : null;
        if ($d['status'] === 'scheduled') {
            if (! $input || $input->isPast()) {
                $this->fail($r, 'publish_at', 'Choose a future date and time to schedule the article.');
            }
            $publishedAt = $input;
        } elseif ($d['status'] === 'published') {
            $publishedAt = $input && ! $input->isFuture() ? $input : ($publishedAt && ! $publishedAt->isFuture() ? $publishedAt : now());
        }
        $oldSlug = $post->slug;
        $wasPublic = ! $isNew && $post->status !== 'draft';

        DB::transaction(function () use ($post, $d, $r, $publishedAt, $isNew) {
            $post->fill([
                'title' => $d['title'], 'slug' => $this->uniqueSlug(BlogPost::class, ($d['slug'] ?? '') ?: slugify($d['title']), $post->id),
                'excerpt' => $d['excerpt'] ?? null, 'content' => (string) $r->input('content', ''), 'image' => (string) $r->input('image', '') ?: null, 'image_alt' => $d['image_alt'] ?? null,
                'category_id' => $d['category_id'] ?? null ?: null, 'status' => $d['status'], 'published_at' => $publishedAt,
                'is_featured' => $r->boolean('is_featured'), 'seo_title' => $d['seo_title'] ?? null, 'seo_description' => $d['seo_description'] ?? null,
                'author_name' => ($d['author_name'] ?? '') ?: $this->me()->name,
            ]);
            if ($isNew) {
                $post->author_id = $this->me()->id;
            }
            $post->save();
            $tagIds = [];
            foreach (array_unique(array_filter(array_map('trim', explode(',', (string) $r->input('tags', ''))))) as $name) {
                $tagIds[] = BlogTag::query()->firstOrCreate(['slug' => slugify($name)], ['name' => mb_substr($name, 0, 80)])->id;
            }
            $post->tags()->sync($tagIds);
        });

        if (! $isNew) {
            $this->slugChanged('blog', $oldSlug, $post->slug);
        }
        Cache::forget('sitemap.xml');
        Cache::forget('llms.txt');
        Activity::log('blog.'.($isNew ? 'created' : 'updated'), ($isNew ? 'Created' : 'Updated').' article "'.$post->title.'" ('.$post->status.')', 'blog_post', $post->id);
        if ($post->status !== 'draft' && ! $wasPublic) {
            Activity::log('blog.published', ($post->status === 'scheduled' ? 'Scheduled' : 'Published').' article "'.$post->title.'"', 'blog_post', $post->id);
        }
        if ($r->input('after') === 'preview') {
            return redirect()->route('admin.blog.preview', $post);
        }
        $msg = match ($post->status) {
            'published' => 'Article saved and published.',
            'scheduled' => 'Article scheduled for '.en_date($post->published_at, true).'.',
            default => 'Draft saved.',
        };

        return $this->ok('admin.blog.edit', $msg, $post);
    }

    public function preview(BlogPost $post): View
    {
        return PublicBlog::render($post, true);
    }

    public function destroy(BlogPost $post): RedirectResponse
    {
        $post->delete();
        Cache::forget('sitemap.xml');
        Cache::forget('llms.txt');
        Activity::log('blog.deleted', 'Deleted article "'.$post->title.'"', 'blog_post', $post->id);

        return $this->ok('admin.blog.index', 'Article deleted.');
    }

    public function taxonomy(): View
    {
        return view('admin.blog.taxonomy', [
            'title' => 'Blog categories & tags', 'back' => route('admin.blog.index'),
            'categories' => BlogCategory::query()->withCount('posts as n')->orderBy('sort_order')->orderBy('name')->get(),
            'tags' => BlogTag::query()->withCount('posts as n')->orderBy('name')->get(),
        ]);
    }

    public function saveTaxonomy(Request $r): RedirectResponse
    {
        $action = (string) $r->input('action');
        $id = (int) $r->input('id');
        switch ($action) {
            case 'category.save':
                $d = $this->check($r, ['name' => 'required|string|max:120', 'description' => 'nullable|string|max:500', 'sort_order' => 'nullable|integer']);
                $row = ['name' => $d['name'], 'slug' => $this->uniqueSlug(BlogCategory::class, slugify($d['name']), $id ?: null), 'description' => $d['description'] ?? null, 'sort_order' => (int) ($d['sort_order'] ?? 0)];
                $id ? BlogCategory::query()->findOrFail($id)->update($row) : BlogCategory::query()->create($row);
                break;
            case 'category.delete':
                BlogCategory::query()->findOrFail($id)->delete();
                break;
            case 'tag.save':
                $d = $this->check($r, ['name' => 'required|string|max:80']);
                BlogTag::query()->findOrFail($id)->update(['name' => $d['name'], 'slug' => $this->uniqueSlug(BlogTag::class, slugify($d['name']), $id)]);
                break;
            case 'tag.delete':
                BlogTag::query()->findOrFail($id)->delete();
                break;
            default:
                return back()->with('error', 'Unknown action.');
        }
        Activity::log('blog.taxonomy', 'Blog '.str_replace('.', ' ', $action), 'blog', $id ?: null);

        return $this->ok('admin.blog.taxonomy', 'Saved.');
    }
}
