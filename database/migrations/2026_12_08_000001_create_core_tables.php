<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('email', 190)->unique();
            $t->string('password', 255);
            $t->rememberToken();
            $t->string('role', 30)->default('admin');
            $t->text('permissions')->nullable();
            $t->string('avatar', 255)->nullable();
            $t->boolean('notify_bookings')->default(true);
            $t->boolean('notify_inquiries')->default(true);
            $t->boolean('notify_system')->default(true);
            $t->boolean('is_active')->default(true);
            $t->dateTime('last_login_at')->nullable();
            $t->timestamps();
        });

        Schema::create('password_resets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $t->string('token_hash', 64)->unique();
            $t->dateTime('expires_at');
            $t->dateTime('used_at')->nullable();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key', 120)->unique();
            $t->longText('setting_value')->nullable();
            $t->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->string('admin_name', 120)->nullable();
            $t->string('action', 80)->index();
            $t->string('subject_type', 60)->nullable();
            $t->bigInteger('subject_id')->nullable();
            $t->string('description', 500)->nullable();
            $t->timestamps();
        });


        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $t->string('path', 255);
            $t->string('original_name', 255)->nullable();
            $t->string('mime', 60)->nullable();
            $t->integer('size')->default(0);
            $t->integer('width')->default(0);
            $t->integer('height')->default(0);
            $t->string('alt', 255)->nullable();
            $t->boolean('has_webp')->default(false);
            $t->foreignId('uploaded_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('slug', 160)->unique();
            $t->string('region', 20)->default('zanzibar');
            $t->text('description')->nullable();
            $t->string('image', 255)->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_visible')->default(true);
            $t->string('seo_title', 190)->nullable();
            $t->string('seo_description', 300)->nullable();
            $t->timestamps();
        });

        Schema::create('destinations', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('slug', 160)->unique();
            $t->string('region', 20)->default('zanzibar');
            $t->string('summary', 500)->nullable();
            $t->longText('description')->nullable();
            $t->string('image', 255)->nullable();
            $t->text('gallery')->nullable();
            $t->boolean('is_published')->default(true);
            $t->integer('sort_order')->default(0);
            $t->string('seo_title', 190)->nullable();
            $t->string('seo_description', 300)->nullable();
            $t->timestamps();
        });

        Schema::create('tours', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('destination_id')->nullable()->constrained('destinations')->nullOnDelete();
            $t->string('title', 200);
            $t->string('slug', 200)->unique();
            $t->string('region', 20)->default('zanzibar');
            $t->string('tour_type', 20)->default('excursion');
            $t->string('summary', 500)->nullable();
            $t->longText('description')->nullable();
            $t->text('highlights')->nullable();
            $t->string('duration', 100)->nullable();
            $t->text('departure_info')->nullable();
            $t->text('included')->nullable();
            $t->text('excluded')->nullable();
            $t->longText('practical_info')->nullable();
            $t->string('pricing_mode', 20)->default('on_request');
            $t->decimal('base_price', 10, 2)->nullable();
            $t->string('tier_price_type', 20)->default('per_person');
            $t->text('price_notes')->nullable();
            $t->integer('min_participants')->default(1);
            $t->integer('max_participants')->default(20);
            $t->string('status', 20)->default('draft');
            $t->text('checklist')->nullable();
            $t->dateTime('verified_at')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->boolean('is_featured')->default(false);
            $t->integer('featured_order')->default(0);
            $t->string('image', 255)->nullable();
            $t->string('seo_title', 190)->nullable();
            $t->string('seo_description', 300)->nullable();
            $t->text('admin_notes')->nullable();
            $t->integer('views')->default(0);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
            $t->index(['status', 'verified_at']);
        });

        Schema::create('tour_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $t->string('path', 255);
            $t->string('alt', 255)->nullable();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('tour_itinerary', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $t->integer('day_number')->default(1);
            $t->string('title', 200);
            $t->text('description')->nullable();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('tour_faqs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $t->string('question', 300);
            $t->text('answer');
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('tour_options', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $t->string('name', 200);
            $t->string('description', 500)->nullable();
            $t->decimal('price', 10, 2)->default(0);
            $t->string('price_type', 20)->default('per_person');
            $t->boolean('is_active')->default(true);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('tour_price_tiers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $t->integer('min_people');
            $t->integer('max_people')->nullable();
            $t->decimal('price', 10, 2);
            $t->timestamps();
        });

        Schema::create('tour_related', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $t->foreignId('related_tour_id')->constrained('tours')->cascadeOnDelete();
            $t->unique(['tour_id', 'related_tour_id']);
        });

        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->unique();
            $t->string('tracking_token_hash', 64);
            $t->text('tracking_token_enc')->nullable();
            $t->foreignId('tour_id')->nullable()->constrained('tours')->nullOnDelete();
            $t->string('tour_title', 200);
            $t->date('travel_date');
            $t->integer('participants');
            $t->text('options')->nullable();
            $t->text('requirements')->nullable();
            $t->string('customer_name', 150);
            $t->string('email', 190)->index();
            $t->string('phone', 40);
            $t->string('country', 80);
            $t->text('special_requests')->nullable();
            $t->decimal('base_total', 10, 2)->nullable();
            $t->decimal('options_total', 10, 2)->default(0);
            $t->decimal('estimated_total', 10, 2)->nullable();
            $t->boolean('price_on_request')->default(false);
            $t->text('price_breakdown')->nullable();
            $t->string('status', 20)->default('received')->index();
            $t->string('submission_key', 64)->unique();
            $t->dateTime('confirmed_at')->nullable();
            $t->foreignId('confirmed_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->text('internal_notes')->nullable();
            $t->string('pdf_path', 255)->nullable();
            $t->timestamps();
        });

        Schema::create('booking_status_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $t->string('from_status', 20)->nullable();
            $t->string('to_status', 20);
            $t->text('note')->nullable();
            $t->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('email_logs', function (Blueprint $t) {
            $t->id();
            $t->string('recipient', 190)->index();
            $t->string('type', 60)->index();
            $t->string('subject', 255);
            $t->string('status', 20)->default('queued');
            $t->text('error')->nullable();
            $t->string('related_type', 40)->nullable();
            $t->bigInteger('related_id')->nullable();
            $t->timestamps();
        });

        Schema::create('booking_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $t->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->string('subject', 255);
            $t->text('body');
            $t->foreignId('email_log_id')->nullable()->constrained('email_logs')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->default('contact')->index();
            $t->string('name', 150);
            $t->string('email', 190);
            $t->string('phone', 40)->nullable();
            $t->string('subject', 200)->nullable();
            $t->string('tour_interest', 200)->nullable();
            $t->date('travel_date')->nullable();
            $t->integer('people')->nullable();
            $t->text('message')->nullable();
            $t->string('status', 20)->default('new')->index();
            $t->dateTime('opened_at')->nullable();
            $t->foreignId('opened_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->string('source_url', 255)->nullable();
            $t->string('submission_key', 64)->unique();
            $t->timestamps();
        });

        Schema::create('inquiry_replies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('inquiry_id')->constrained('inquiries')->cascadeOnDelete();
            $t->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->string('subject', 255);
            $t->text('body');
            $t->foreignId('email_log_id')->nullable()->constrained('email_logs')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tour_id')->nullable()->constrained('tours')->nullOnDelete();
            $t->string('name', 120);
            $t->string('email', 190)->nullable();
            $t->string('country', 80)->nullable();
            $t->integer('rating')->default(5);
            $t->string('title', 200)->nullable();
            $t->text('body');
            $t->string('travel_month', 20)->nullable();
            $t->string('status', 20)->default('pending')->index();
            $t->dateTime('approved_at')->nullable();
            $t->timestamps();
        });

        Schema::create('blog_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('slug', 140)->unique();
            $t->string('description', 500)->nullable();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('blog_tags', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->string('slug', 100)->unique();
            $t->timestamps();
        });

        Schema::create('blog_posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->nullable()->constrained('blog_categories')->nullOnDelete();
            $t->foreignId('author_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->string('author_name', 120)->nullable();
            $t->string('title', 220);
            $t->string('slug', 220)->unique();
            $t->string('excerpt', 500)->nullable();
            $t->longText('content')->nullable();
            $t->string('image', 255)->nullable();
            $t->string('image_alt', 255)->nullable();
            $t->string('status', 20)->default('draft')->index();
            $t->dateTime('published_at')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->string('seo_title', 190)->nullable();
            $t->string('seo_description', 300)->nullable();
            $t->integer('views')->default(0);
            $t->timestamps();
        });

        Schema::create('blog_post_tag', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained('blog_posts')->cascadeOnDelete();
            $t->foreignId('tag_id')->constrained('blog_tags')->cascadeOnDelete();
            $t->unique(['post_id', 'tag_id']);
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('question', 300);
            $t->text('answer');
            $t->string('group_name', 80)->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_visible')->default(true);
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('title', 200);
            $t->string('slug', 200)->unique();
            $t->string('template', 30)->default('default');
            $t->string('intro', 500)->nullable();
            $t->longText('content')->nullable();
            $t->string('hero_image', 255)->nullable();
            $t->string('team_image', 255)->nullable();
            $t->string('status', 20)->default('published');
            $t->boolean('is_system')->default(false);
            $t->string('seo_title', 190)->nullable();
            $t->string('seo_description', 300)->nullable();
            $t->timestamps();
        });

        Schema::create('home_sections', function (Blueprint $t) {
            $t->id();
            $t->string('section_key', 60)->unique();
            $t->string('label', 100);
            $t->string('eyebrow', 150)->nullable();
            $t->string('title', 250)->nullable();
            $t->text('subtitle')->nullable();
            $t->longText('body')->nullable();
            $t->string('image', 255)->nullable();
            $t->string('image_2', 255)->nullable();
            $t->string('button_label', 100)->nullable();
            $t->string('button_url', 255)->nullable();
            $t->longText('data')->nullable();
            $t->boolean('is_visible')->default(true);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $t) {
            $t->id();
            $t->string('location', 30)->default('header')->index();
            $t->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $t->string('label', 120);
            $t->string('link_type', 30)->default('url');
            $t->string('url', 255)->nullable();
            $t->boolean('new_tab')->default(false);
            $t->boolean('is_visible')->default(true);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $t->string('from_path', 255)->unique();
            $t->string('to_path', 255);
            $t->integer('status_code')->default(301);
            $t->integer('hits')->default(0);
            $t->timestamps();
        });

        Schema::create('analytics_pageviews', function (Blueprint $t) {
            $t->id();
            $t->date('day')->index();
            $t->string('path', 255);
            $t->string('page_type', 30)->nullable();
            $t->bigInteger('ref_id')->nullable();
            $t->string('visitor_hash', 64);
            $t->string('source', 30)->default('direct');
            $t->string('referrer_host', 150)->nullable();
            $t->string('device', 20)->default('desktop');
            $t->string('browser_lang', 10)->nullable();
            $t->string('country', 2)->nullable();
            $t->timestamps();
            $t->index(['day', 'visitor_hash']);
            $t->index(['page_type', 'ref_id']);
        });
    }

    public function down(): void
    {
        foreach (['analytics_pageviews', 'redirects', 'menu_items', 'home_sections', 'pages', 'faqs', 'blog_post_tag', 'blog_posts', 'blog_tags', 'blog_categories', 'reviews', 'inquiry_replies', 'inquiries', 'booking_messages', 'email_logs', 'booking_status_history', 'bookings', 'tour_related', 'tour_price_tiers', 'tour_options', 'tour_faqs', 'tour_itinerary', 'tour_images', 'tours', 'destinations', 'categories', 'media', 'activity_logs', 'settings', 'password_resets', 'admins'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
