<?php

use App\Models\Admin;
use App\Models\Tour;
use App\Services\Analytics;
use App\Services\Backup;
use App\Services\Catalog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

/*
| Project commands. Run `php artisan list site` / `php artisan list admin` to see them.
*/

Artisan::command('admin:create {email} {name=Super Admin}', function (string $email, string $name) {
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Please give a valid email address.');

        return 1;
    }
    if (Admin::query()->where('email', mb_strtolower($email))->exists()) {
        $this->error('An administrator with this email already exists.');

        return 1;
    }
    // The password is read from ADMIN_PASSWORD or asked for (hidden input) – never passed as an argument.
    $password = (string) (getenv('ADMIN_PASSWORD') ?: $this->secret('Password (min. 10 characters)'));
    if (mb_strlen($password) < 10) {
        $this->error('The password must have at least 10 characters.');

        return 1;
    }
    $role = Admin::query()->where('role', 'super_admin')->exists() ? 'admin' : 'super_admin';
    Admin::query()->create(['name' => $name, 'email' => mb_strtolower($email), 'password' => $password, 'role' => $role, 'is_active' => true]);
    $this->info("Created {$role} account for {$email}.");

    return 0;
})->purpose('Create the Super Admin (first account) or an additional administrator');

Artisan::command('site:demo-publish {--force}', function () {
    if (app()->isProduction() && ! $this->option('force')) {
        $this->error('Refusing to run in production. Demo publishing is for local previews only.');

        return 1;
    }
    $n = Tour::query()->update(['status' => 'published', 'verified_at' => now(), 'checklist' => json_encode(array_fill_keys(array_keys(Tour::CHECKLIST), true))]);
    Catalog::forgetCaches();
    Cache::forget('sitemap.xml');
    $this->info("$n tours marked as verified and published for a LOCAL preview only.");

    return 0;
})->purpose('LOCAL PREVIEW ONLY: publish all seeded tours without real verification');

Artisan::command('site:backup {--with-env}', function () {
    $name = Backup::create((bool) $this->option('with-env'));
    $this->info('Backup created: storage/app/backups/'.$name);
})->purpose('Create a database backup (zip) in storage/app/backups');

Artisan::command('site:restore {file} {--force}', function (string $file) {
    $path = is_file($file) ? $file : Backup::path(basename($file));
    if (! $path) {
        $this->error('Backup not found: '.$file);

        return 1;
    }
    if (! $this->option('force') && ! $this->confirm('This REPLACES the current database with '.basename($path).'. Continue?')) {
        return 1;
    }
    $n = Backup::restore($path);
    $this->info("Restored $n statements from ".basename($path).'.');

    return 0;
})->purpose('Restore a database backup (replaces all current data)');

Artisan::command('site:prune-analytics', function () {
    $this->info(Analytics::prune().' old page-view rows removed.');
})->purpose('Remove raw analytics rows older than 25 months');

Artisan::command('site:scenes', function () {
    require database_path('tools/generate_scenes.php');
})->purpose('Re-generate the illustrated placeholder images in public/assets/img/scenes');

// Scheduler (Hostinger: cron job "php artisan schedule:run" every minute, or daily is enough here).
Schedule::command('site:prune-analytics')->monthly();
Schedule::command('site:backup')->dailyAt('03:15');
