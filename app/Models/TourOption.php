<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TourOption extends Model
{
    protected $table = 'tour_options';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
