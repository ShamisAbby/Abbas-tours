<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscriber extends Model
{
    public const STATUSES = ['pending' => 'Awaiting confirmation', 'confirmed' => 'Subscribed', 'unsubscribed' => 'Unsubscribed'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['consented_at' => 'datetime', 'confirmed_at' => 'datetime', 'unsubscribed_at' => 'datetime'];
    }
}
