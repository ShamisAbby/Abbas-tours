<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Reviews are only shown publicly after an administrator approved them. */
class Review extends Model
{
    public const STATUSES = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'rating' => 'integer'];
    }

    public function scopeApproved(Builder $q): Builder
    {
        return $q->where('reviews.status', 'approved');
    }

    public function getTourTitleAttribute(): ?string
    {
        return $this->tour?->title;
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }
}
