<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Services\Activity;
use App\Services\Analytics;
use App\Services\Backup;
use App\Services\Mail\Mailer;
use App\Services\Mail\Notifier;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SystemController extends AdminController
{
    public function index(): View
    {
        return view('admin.system.index', [
            'title' => 'System',
            'maintenance' => Settings::get('maintenance_mode') === '1',
            'message' => Settings::get('maintenance_message'),
            'backups' => Backup::list(),
            'env' => [
                'Laravel version' => app()->version(),
                'PHP version' => PHP_VERSION,
                'Database' => DB::connection()->getDriverName(),
                'Environment' => app()->environment().(config('app.debug') ? ' (debug ON – turn off in production!)' : ''),
                'Mail' => Settings::get('smtp_host') ? 'SMTP ('.Settings::get('smtp_host').')' : 'fallback mailer: '.Mailer::mailer()[0],
                'Config cached' => app()->configurationIsCached() ? 'yes' : 'no',
                'WebP support' => function_exists('imagewebp') ? 'yes' : 'no',
                'Max upload size' => ini_get('upload_max_filesize'),
                'Uploads folder writable' => is_writable(public_path('uploads')) ? 'yes' : 'NO',
                'Storage folder writable' => is_writable(storage_path()) ? 'yes' : 'NO',
                'APP_KEY set' => config('app.key') ? 'yes' : 'NO',
            ],
        ]);
    }

    public function maintenance(Request $r): RedirectResponse
    {
        $on = $r->boolean('enabled');
        Settings::set('maintenance_mode', $on ? '1' : '0');
        Settings::set('maintenance_message', mb_substr(trim((string) $r->input('message', '')), 0, 500));
        Activity::log('system.maintenance', 'Maintenance mode '.($on ? 'ENABLED' : 'disabled'), 'system');
        if ($on) {
            Notifier::staffSystem('Maintenance mode enabled', 'Maintenance mode was enabled by '.$this->me()->name.'. Visitors see the maintenance page until it is switched off.');
        }

        return $this->ok('admin.system.index', $on ? 'Maintenance mode is ON. Visitors see the maintenance page; you can still use the dashboard and preview the site while signed in.' : 'Maintenance mode is OFF. The website is public again.');
    }

    /** Clears caches only – never uploads, database records or application files. */
    public function clearCache(): RedirectResponse
    {
        $wasCached = app()->configurationIsCached();
        Cache::flush();
        Settings::flush();
        Artisan::call('view:clear');
        if ($wasCached) {
            // Rebuild the production caches right away so the site stays fast.
            Artisan::call('optimize:clear');
            Artisan::call('optimize');
        }
        $opcache = function_exists('opcache_reset') && @opcache_reset();
        Analytics::prune();
        Activity::log('system.cache', 'Cleared caches'.($wasCached ? ' and rebuilt config/route cache' : '').($opcache ? ', OPcache reset' : ''), 'system');

        return $this->ok('admin.system.index', 'Caches cleared: application, settings, menu/sitemap and compiled views'.($wasCached ? ' (config/route cache rebuilt)' : '').($opcache ? ', PHP OPcache' : '').'. Uploads and data were not touched.');
    }

    public function backup(Request $r): RedirectResponse
    {
        try {
            $name = Backup::create($r->boolean('include_env'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Backup failed: '.$e->getMessage());
        }
        Activity::log('system.backup', 'Created backup '.$name.($r->boolean('include_env') ? ' (incl. .env)' : ''), 'system');

        return $this->ok('admin.system.index', 'Backup created: '.$name.'. Download it and keep a copy off the server.');
    }

    public function download(string $file): BinaryFileResponse
    {
        $path = Backup::path($file) ?? abort(404);
        Activity::log('system.backup_download', 'Downloaded backup '.basename($path), 'system');

        return response()->download($path);
    }

    public function deleteBackup(string $file): RedirectResponse
    {
        $path = Backup::path($file) ?? abort(404);
        @unlink($path);
        Activity::log('system.backup_deleted', 'Deleted backup '.basename($path), 'system');

        return $this->ok('admin.system.index', 'Backup deleted.');
    }

    public function activity(Request $r): View
    {
        $q = trim((string) $r->query('q', ''));
        $rows = ActivityLog::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('description', 'like', "%$q%")->orWhere('action', 'like', "%$q%")->orWhere('admin_name', 'like', "%$q%")))
            ->when((int) $r->query('admin'), fn ($w, $a) => $w->where('admin_id', $a))
            ->when($r->query('from'), fn ($w, $from) => $w->whereDate('created_at', '>=', $from))
            ->when($r->query('to'), fn ($w, $to) => $w->whereDate('created_at', '<=', $to))
            ->orderByDesc('id')->paginate(50)->withQueryString();

        return view('admin.system.activity', ['title' => 'Activity log', 'rows' => $rows, 'admins' => Admin::query()->orderBy('name')->get(['id', 'name'])]);
    }
}
