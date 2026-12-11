<?php

namespace App\Http\Controllers\Admin;

use App\Models\Media;
use App\Models\Setting;
use App\Services\Activity;
use App\Services\Images;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MediaController extends AdminController
{
    private function query(Request $r): Builder
    {
        $q = trim((string) $r->query('q', ''));

        return Media::query()->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('original_name', 'like', "%$q%")->orWhere('alt', 'like', "%$q%")->orWhere('path', 'like', "%$q%")))->orderByDesc('id');
    }

    public function index(Request $r): View
    {
        $rows = $this->query($r)->paginate(48)->withQueryString();
        $usage = [];
        foreach ($rows as $m) {
            $usage[$m->id] = $this->usage($m->path);
        }

        return view('admin.media.index', ['title' => 'Media library', 'rows' => $rows, 'usage' => $usage]);
    }

    /** How often an image is used (images still shown on the site cannot be deleted by accident). */
    private function usage(string $path): int
    {
        $n = 0;
        foreach ([['tours', 'image'], ['tour_images', 'path'], ['categories', 'image'], ['destinations', 'image'], ['blog_posts', 'image'], ['pages', 'hero_image'], ['pages', 'team_image'], ['home_sections', 'image'], ['home_sections', 'image_2'], ['admins', 'avatar']] as [$t, $c]) {
            $n += DB::table($t)->where($c, $path)->count();
        }
        $n += Setting::query()->where('setting_value', $path)->count();
        $like = '%'.$path.'%';
        foreach ([['destinations', 'gallery'], ['blog_posts', 'content'], ['pages', 'content'], ['tours', 'description']] as [$t, $c]) {
            $n += DB::table($t)->where($c, 'like', $like)->count();
        }

        return $n;
    }

    private function item(Media $m): array
    {
        return ['id' => $m->id, 'path' => $m->path, 'url' => media_variant($m->path, 'medium'), 'thumb' => media_variant($m->path, 'thumb'), 'name' => $m->original_name, 'alt' => $m->alt];
    }

    public function picker(Request $r): JsonResponse
    {
        $per = 60;
        $page = max(1, (int) $r->query('page', 1));
        $rows = $this->query($r)->offset(($page - 1) * $per)->limit($per + 1)->get();

        return response()->json([
            'items' => $rows->take($per)->map(fn ($m) => $this->item($m))->values()->all(),
            'has_more' => $rows->count() > $per,
        ]);
    }

    public function upload(Request $r): JsonResponse
    {
        $file = $r->file('file');
        if (! $file) {
            return response()->json(['message' => 'No file received. It may exceed the server upload limit.'], 422);
        }
        $res = Images::upload($file, $this->me()->id, (string) $r->input('alt', ''));
        if (! $res['ok']) {
            return response()->json(['message' => $res['error']], 422);
        }
        Activity::log('media.uploaded', 'Uploaded '.$res['media']->original_name, 'media', $res['media']->id);

        return response()->json(['ok' => true, 'item' => $this->item($res['media'])]);
    }

    public function update(Request $r, Media $media): JsonResponse|RedirectResponse
    {
        $media->update(['alt' => mb_substr((string) $r->input('alt', ''), 0, 250) ?: null]);

        return $r->expectsJson() ? response()->json(['ok' => true]) : back()->with('success', 'Description saved.');
    }

    public function destroy(Request $r, Media $media): RedirectResponse
    {
        if (($n = $this->usage($media->path)) > 0 && ! $r->boolean('force')) {
            return back()->with('error', 'This image is still used in '.$n.' place(s) on the website. Replace it there first.');
        }
        Images::delete($media);
        Activity::log('media.deleted', 'Deleted image '.$media->original_name, 'media', $media->id);

        return back()->with('success', 'Image deleted.');
    }
}
