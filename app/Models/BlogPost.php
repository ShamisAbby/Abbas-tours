<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BlogPost extends Model
{
    public const STATUSES = ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'published' => 'Published'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'is_featured' => 'boolean'];
    }

    /** Published, or scheduled with a publication date that has passed. */
    public function scopeLive(Builder $q): Builder
    {
        return $q->whereIn('blog_posts.status', ['published', 'scheduled'])
            ->whereNotNull('blog_posts.published_at')
            ->where('blog_posts.published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return in_array($this->status, ['published', 'scheduled'], true) && $this->published_at && $this->published_at->lte(now());
    }

    public function getCategoryNameAttribute(): ?string
    {
        return $this->category?->name;
    }

    public function getCategorySlugAttribute(): ?string
    {
        return $this->category?->slug;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'author_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(BlogTag::class, 'blog_post_tag', 'post_id', 'tag_id');
    }
}
