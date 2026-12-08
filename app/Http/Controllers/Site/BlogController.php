<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $r): View
    {
        return $this->listing($r, null);
    }

    public function category(Request $r, string $slug): View
    {
        return $this->listing($r, BlogCategory::query()->where('slug', $slug)->firstOrFail());
    }

    private function listing(Request $r, ?BlogCategory $cat): View
    {
        $q = mb_substr((string) $r->query('q', ''), 0, 80);
        $tag = (string) $r->query('tag', '');
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
        $posts = BlogPost::query()->live()->with('category:id,name,slug')
            ->when($cat, fn ($w) => $w->where('category_id', $cat->id))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('title', 'like', $like)->orWhere('excerpt', 'like', $like)->orWhere('content', 'like', $like)))
            ->when($tag !== '', fn ($w) => $w->whereHas('tags', fn ($t) => $t->where('slug', $tag)))
            ->orderByDesc('published_at')
            ->paginate((int) config('site.per_page.blog', 9), ['*'], 'seite')->withQueryString();
        abort_if($posts->currentPage() > 1 && $posts->isEmpty(), 404);

        seo()->set([
            'title' => $cat ? $cat->name.' – Reiseblog' : 'Reiseblog: Tipps für Sansibar & Tansania',
            'description' => $cat?->description ?: 'Reiseführer, Safari-Tipps und Kultur: unser Blog rund um Sansibar und Tansania – beste Reisezeit, Vorbereitung und lokale Erlebnisse.',
            'canonical' => ($cat ? route('blog.category', $cat->slug) : route('blog.index')).($posts->currentPage() > 1 ? '?seite='.$posts->currentPage() : ''),
        ]);
        if ($q !== '' || $tag !== '') {
            seo()->set(['noindex' => true]);
        }
        seo()->breadcrumbs($cat ? ['Blog' => 'blog', $cat->name => null] : ['Blog' => null]);

        return view('site.blog.index', [
            'posts' => $posts, 'cat' => $cat, 'q' => $q,
            'featured' => ! $cat && $q === '' && $tag === '' && $posts->currentPage() === 1
                ? BlogPost::query()->live()->with('category:id,name,slug')->where('is_featured', true)->orderByDesc('published_at')->first() : null,
            'categories' => BlogCategory::query()->withCount(['posts as n' => fn ($p) => $p->live()])->orderBy('sort_order')->orderBy('name')->get(),
            'pageType' => 'listing',
        ]);
    }

    public function show(string $slug): View
    {
        $post = BlogPost::query()->live()->where('slug', $slug)->first() ?? abort(404, 'Dieser Artikel wurde nicht gefunden.');
        BlogPost::query()->whereKey($post->id)->increment('views');

        return self::render($post, false);
    }

    /** Shared by the public page and the admin preview. */
    public static function render(BlogPost $post, bool $preview): View
    {
        $post->loadMissing(['category:id,name,slug', 'tags']);
        $related = BlogPost::query()->live()->whereKeyNot($post->id)
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [(int) $post->category_id])
            ->orderByDesc('published_at')->limit(3)->get();
        seo()->set([
            'title' => $post->seo_title ?: $post->title,
            'description' => $post->seo_description ?: ($post->excerpt ?: str_limit($post->content, 155)),
            'canonical' => route('blog.show', $post->slug),
            'image' => $post->image,
            'type' => 'article',
            'noindex' => $preview ?: null,
        ])->breadcrumbs(['Blog' => 'blog', $post->title => null])->articleSchema($post);

        return view('site.blog.show', ['post' => $post, 'related' => $related, 'preview' => $preview, 'pageType' => 'post', 'pageId' => $post->id]);
    }
}
