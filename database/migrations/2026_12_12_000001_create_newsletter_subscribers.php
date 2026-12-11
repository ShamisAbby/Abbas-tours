<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('subscribers')) {
            return;
        }
        Schema::create('subscribers', function (Blueprint $t) {
            $t->id();
            $t->string('email', 190)->unique();
            $t->string('token', 64)->unique();
            $t->string('status', 20)->default('pending')->index(); // pending | confirmed | unsubscribed
            $t->string('source', 60)->nullable();
            $t->timestamp('consented_at')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('unsubscribed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscribers');
    }
};
