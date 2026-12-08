<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    public const STATUSES = [
        'received' => ['de' => 'Eingegangen', 'en' => 'Received'],
        'under_review' => ['de' => 'In Prüfung', 'en' => 'Under review'],
        'confirmed' => ['de' => 'Bestätigt', 'en' => 'Confirmed'],
        'rejected' => ['de' => 'Abgelehnt', 'en' => 'Rejected'],
        'cancelled' => ['de' => 'Storniert', 'en' => 'Cancelled'],
        'completed' => ['de' => 'Abgeschlossen', 'en' => 'Completed'],
    ];

    /** Allowed manual transitions. A booking is never confirmed automatically. */
    public const TRANSITIONS = [
        'received' => ['under_review', 'confirmed', 'rejected', 'cancelled'],
        'under_review' => ['confirmed', 'rejected', 'cancelled'],
        'confirmed' => ['completed', 'cancelled'],
        'rejected' => ['under_review'],
        'cancelled' => [],
        'completed' => [],
    ];

    protected $guarded = ['id'];

    protected $hidden = ['tracking_token_hash', 'tracking_token_enc'];

    protected function casts(): array
    {
        return [
            'travel_date' => 'date',
            'options' => 'array',
            'price_breakdown' => 'array',
            'price_on_request' => 'boolean',
            'confirmed_at' => 'datetime',
            'base_total' => 'decimal:2',
            'options_total' => 'decimal:2',
            'estimated_total' => 'decimal:2',
        ];
    }

    public static function label(string $status, string $lang = 'de'): string
    {
        return self::STATUSES[$status][$lang] ?? $status;
    }

    public function statusLabel(string $lang = 'de'): string
    {
        return self::label($this->status, $lang);
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'confirmed_by');
    }

    public function history(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(BookingMessage::class)->orderByDesc('id');
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class, 'related_id')->where('related_type', 'booking')->orderByDesc('id');
    }
}
