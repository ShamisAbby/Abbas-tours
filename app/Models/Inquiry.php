<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inquiry extends Model
{
    public const STATUSES = ['new' => 'New', 'opened' => 'Opened', 'replied' => 'Replied', 'closed' => 'Closed'];

    public const TYPES = ['contact' => 'Contact', 'quote' => 'Quote request'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['travel_date' => 'date', 'opened_at' => 'datetime'];
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'opened_by');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(InquiryReply::class)->orderBy('id');
    }
}
