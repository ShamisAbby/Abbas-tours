<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** The Ngorongoro scene is now a lion photo; Jozani keeps its own illustration. */
    public function up(): void
    {
        foreach (['destinations', 'tours'] as $table) {
            DB::table($table)
                ->where('slug', 'like', 'jozani%')
                ->where('image', 'assets/img/scenes/ngorongoro.jpg')
                ->update(['image' => 'assets/img/scenes/jozani.jpg']);
        }

        $swap = fn (string $table, string $like, string $to) => DB::table($table)->where('slug', 'like', $like)->where('image', 'like', 'assets/img/scenes/%')->update(['image' => 'assets/img/scenes/'.$to.'.jpg']);
        $swap('destinations', 'serengeti%', 'safari-balloon');
        $swap('destinations', 'tarangire%', 'tarangire');
        $swap('tours', 'tarangire%', 'tarangire');
    }

    public function down(): void
    {
    }
};
