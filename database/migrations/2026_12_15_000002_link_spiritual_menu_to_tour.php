<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** The header menu entry "Spirituelle Reisen" opens the private spiritual tour directly. */
    public function up(): void
    {
        $slug = 'private-spirituelle-tour-pete-kuumbi-hoehle-mkuza-cave';
        if (! DB::table('tours')->where('slug', $slug)->exists()) {
            return;
        }
        DB::table('menu_items')->where('location', 'header')->where('label', 'Spirituelle Reisen')->update(['url' => 'touren/'.$slug, 'updated_at' => now()]);
    }

    public function down(): void
    {
    }
};
