<?php

namespace App\Models;

use App\Services\Pricing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A tour is publicly visible ONLY when it is published AND has been verified by an
 * administrator (verified_at is set after the verification checklist was completed).
 */
class Tour extends Model
{
    public const CHECKLIST = [
        'content' => 'Title, summary and description reviewed for accuracy',
        'pricing' => 'Prices and price conditions verified (or "price on request" confirmed)',
        'logistics' => 'Duration, departure/pick-up and itinerary confirmed',
        'inclusions' => 'Included / not included lists confirmed',
        'images' => 'Photos are real, relevant and licensed for use',
        'practical' => 'Practical information and FAQs checked',
        'seo' => 'SEO title, description and URL reviewed',
    ];

    public const REGIONS = ['zanzibar' => 'Sansibar', 'tanzania' => 'Tansania (Festland)', 'both' => 'Sansibar & Tansania'];

    public const REGIONS_EN = ['zanzibar' => 'Zanzibar', 'tanzania' => 'Mainland Tanzania', 'both' => 'Zanzibar & Tanzania'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'verified_at' => 'datetime',
            'is_featured' => 'boolean',
            'base_price' => 'decimal:2',
        ];
    }

    public function scopePublic(Builder $q): Builder
    {
        return $q->where('tours.status', 'published')->whereNotNull('tours.verified_at');
    }

    public function isPublic(): bool
    {
        return $this->status === 'published' && $this->verified_at !== null;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(TourImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function itinerary(): HasMany
    {
        return $this->hasMany(TourItinerary::class)->orderBy('sort_order')->orderBy('day_number');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(TourFaq::class)->orderBy('sort_order');
    }

    public function options(): HasMany
    {
        return $this->hasMany(TourOption::class)->orderBy('sort_order')->orderBy('id');
    }

    public function tiers(): HasMany
    {
        return $this->hasMany(TourPriceTier::class)->orderBy('min_people');
    }

    public function related(): BelongsToMany
    {
        return $this->belongsToMany(Tour::class, 'tour_related', 'tour_id', 'related_tour_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** "ab 120 € p. P." or "Preis auf Anfrage". */
    public function getPriceLabelAttribute(): string
    {
        return Pricing::label($this);
    }

    public function getFromPriceAttribute(): ?float
    {
        return Pricing::fromPrice($this);
    }

    /** Automatic data checks shown next to the manual checklist. */
    public function autoChecks(): array
    {
        $tierCount = $this->relationLoaded('tiers') ? $this->tiers->count() : $this->tiers()->count();
        $imageCount = $this->relationLoaded('images') ? $this->images->count() : $this->images()->count();

        return [
            'Has a main photo' => ! empty($this->image) || $imageCount > 0,
            'Has a summary' => trim((string) $this->summary) !== '',
            'Has a description' => trim(strip_tags((string) $this->description)) !== '',
            'Has a category' => ! empty($this->category_id),
            'Has a duration' => trim((string) $this->duration) !== '',
            'Pricing is complete' => match ($this->pricing_mode) {
                'per_person' => (float) $this->base_price > 0,
                'group_tiers' => $tierCount > 0,
                default => true,
            },
        ];
    }

    public function checklistComplete(): bool
    {
        $manual = (array) $this->checklist;
        foreach (array_keys(self::CHECKLIST) as $key) {
            if (empty($manual[$key])) {
                return false;
            }
        }

        return ! in_array(false, $this->autoChecks(), true);
    }

    // Convenience accessors used by the views (category / destination names).
    public function getCategoryNameAttribute(): ?string
    {
        return $this->category?->name;
    }

    public function getCategorySlugAttribute(): ?string
    {
        return $this->category?->slug;
    }

    public function getDestinationNameAttribute(): ?string
    {
        return $this->destination?->name;
    }

    public function url(): string
    {
        return route('tours.show', $this->slug);
    }
}
