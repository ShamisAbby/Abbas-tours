<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingStatusHistory extends Model
{
    protected $table = 'booking_status_history';

    protected $guarded = ['id'];

    public function getAdminNameAttribute(): ?string
    {
        return $this->admin?->name;
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
