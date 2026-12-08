<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Redirect;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

abstract class AdminController extends Controller
{
    protected function me(): Admin
    {
        return admin() ?? abort(401);
    }

    protected function ok(string $route, string $message, mixed $params = []): RedirectResponse
    {
        return redirect()->route($route, $params)->with('success', $message);
    }

    /** @param class-string<Model> $model */
    protected function uniqueSlug(string $model, string $slug, ?int $ignoreId = null): string
    {
        $base = $slug !== '' ? $slug : 'eintrag';
        $candidate = $base;
        $i = 2;
        while ($model::query()->where('slug', $candidate)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $candidate = $base.'-'.$i++;
        }

        return $candidate;
    }

    /** Creates an old URL → new URL redirect (301) when a public slug changes. */
    protected function slugChanged(string $prefix, ?string $old, string $new): void
    {
        if (! $old || $old === $new) {
            return;
        }
        $from = '/'.trim($prefix.'/'.$old, '/');
        $to = '/'.trim($prefix.'/'.$new, '/');
        Redirect::query()->where('from_path', $to)->delete();
        Redirect::query()->updateOrCreate(['from_path' => $from], ['to_path' => $to, 'status_code' => 301]);
        Redirect::query()->where('to_path', $from)->update(['to_path' => $to]);
    }

    protected function rows(mixed $value): array
    {
        return is_array($value) ? array_values($value) : [];
    }

    protected function perPage(): int
    {
        return (int) config('site.per_page.admin', 25);
    }
}
