<?php

use App\Models\Admin;
use App\Services\Seo;
use App\Services\Settings;
use App\Support\SpamGuard;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

/*
 * Small view helpers shared by the public site (German) and the admin dashboard (English).
 */

/** Versioned URL of a file in public/assets (cache-busting by modification time). */
function vasset(string $path): string
{
    $file = public_path('assets/'.ltrim($path, '/'));
    $v = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : '1';

    return asset('assets/'.ltrim($path, '/')).'?v='.$v;
}

/** Public URL of an uploaded media file (stored relative to public/uploads). */
function media_url(?string $path, string $fallback = ''): string
{
    if (! $path) {
        return $fallback !== '' ? $fallback : vasset('img/placeholder.svg');
    }
    if (preg_match('#^https?://#', $path)) {
        return $path;
    }
    if (str_starts_with($path, 'assets/')) {
        return vasset(substr($path, 7));
    }

    return asset('uploads/'.ltrim($path, '/'));
}

/** Variant (thumb / medium) of an uploaded image when it exists. */
function media_variant(?string $path, string $variant = 'medium'): string
{
    if ($path && ! preg_match('#^https?://#', $path)) {
        $info = pathinfo($path);
        $candidate = ($info['dirname'] !== '.' ? $info['dirname'].'/' : '').$info['filename'].'-'.$variant.'.'.($info['extension'] ?? 'jpg');
        // Bundled images (assets/…) and uploads (public/uploads/…) both ship resized variants.
        $file = str_starts_with($candidate, 'assets/') ? public_path($candidate) : public_path('uploads/'.$candidate);
        if (is_file($file)) {
            return media_url($candidate);
        }
    }

    return media_url($path);
}

function setting(string $key, mixed $default = null): mixed
{
    return Settings::get($key, $default);
}

function seo(): Seo
{
    return app(Seo::class);
}

/** German price format: "1.234 €" — or "Preis auf Anfrage" when there is no price. */
function money(float|int|string|null $amount, bool $prefixAb = false): string
{
    if ($amount === null || $amount === '' || (float) $amount <= 0) {
        return 'Preis auf Anfrage';
    }
    $formatted = number_format((float) $amount, (fmod((float) $amount, 1.0) == 0.0) ? 0 : 2, ',', '.').' €';

    return $prefixAb ? 'ab '.$formatted : $formatted;
}

function money_en(float|int|string|null $amount): string
{
    return '€'.number_format((float) $amount, 2, '.', ',');
}

/** URL slug with German transliteration (ä → ae, ß → ss). */
function slugify(string $text): string
{
    $text = strtr($text, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue', 'ß' => 'ss']);
    $text = function_exists('transliterator_transliterate')
        ? (string) transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text)
        : strtolower((string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text));
    $text = preg_replace('/[^a-z0-9]+/', '-', strtolower($text));

    return trim((string) $text, '-') ?: 'eintrag';
}

function str_limit(?string $text, int $limit = 140): string
{
    $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $text)));

    return mb_strlen($text) > $limit ? rtrim(mb_substr($text, 0, $limit - 1)).'…' : $text;
}

function to_timestamp(mixed $date): ?int
{
    if ($date instanceof CarbonInterface || $date instanceof DateTimeInterface) {
        return $date->getTimestamp();
    }
    if ($date === null || $date === '') {
        return null;
    }
    $ts = strtotime((string) $date);

    return $ts === false ? null : $ts;
}

function de_date(mixed $date, bool $withTime = false): string
{
    $ts = to_timestamp($date);
    if ($ts === null) {
        return '';
    }
    $months = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
    $out = date('j', $ts).'. '.$months[(int) date('n', $ts)].' '.date('Y', $ts);

    return $withTime ? $out.', '.date('H:i', $ts).' Uhr' : $out;
}

function en_date(mixed $date, bool $withTime = false): string
{
    $ts = to_timestamp($date);

    return $ts === null ? '—' : date($withTime ? 'd M Y, H:i' : 'd M Y', $ts);
}

/** Decodes a JSON column; accepts already-cast arrays. */
function json_list(mixed $json): array
{
    if (is_array($json)) {
        return $json;
    }
    if (! $json) {
        return [];
    }
    $data = json_decode((string) $json, true);

    return is_array($data) ? $data : [];
}

function reading_time(?string $html): int
{
    return max(1, (int) ceil(str_word_count(strip_tags((string) $html)) / 200));
}

function lines_to_array(?string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text) ?: []), fn ($l) => $l !== ''));
}

/** wa.me link with a prefilled message, or null while no WhatsApp number is configured. */
function whatsapp_link(?string $message = null): ?string
{
    $number = preg_replace('/\D+/', '', (string) setting('whatsapp_number', ''));
    if ($number === '') {
        return null;
    }

    return 'https://wa.me/'.$number.($message ? '?text='.rawurlencode($message) : '');
}

function is_active_path(string $path): bool
{
    $current = '/'.trim(request()->path(), '/');
    $path = '/'.trim(parse_url($path, PHP_URL_PATH) ?? $path, '/');

    return $path === '/' ? $current === '/' : str_starts_with($current, $path);
}

function random_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

/** Link target for menu items: internal paths become absolute URLs. */
function link_url(?string $link): string
{
    $link = (string) $link;
    if ($link === '' || preg_match('#^(https?:)?//|^(mailto|tel):|^\##', $link)) {
        return $link === '' ? url('/') : $link;
    }

    return url($link);
}

/**
 * Responsive <picture> with a WebP source when the upload pipeline produced one.
 * $variant: thumb | medium | full
 */
function picture(?string $path, string $alt, string $variant = 'medium', string $attrs = '', bool $eager = false): HtmlString
{
    $src = $variant === 'full' ? media_url($path) : media_variant($path, $variant);
    $loading = $eager ? 'eager" fetchpriority="high' : 'lazy';
    $img = '<img src="'.e($src).'" alt="'.e($alt).'" loading="'.$loading.'" decoding="async" '.$attrs.'>';
    if ($path && ! preg_match('#^https?://#', $path)) {
        // Serve the WebP twin when it exists (smaller files, same picture).
        $webpPath = (string) preg_replace('/\.(jpe?g|png)$/i', '.webp', (string) parse_url($src, PHP_URL_PATH));
        $rel = ltrim((string) preg_replace('#^'.preg_quote((string) parse_url(url('/'), PHP_URL_PATH), '#').'#', '', $webpPath), '/');
        if ($rel !== '' && str_ends_with($rel, '.webp') && is_file(public_path($rel))) {
            $v = substr(md5((string) filemtime(public_path($rel))), 0, 8);

            return new HtmlString('<picture><source type="image/webp" srcset="'.e(asset($rel).'?v='.$v).'">'.$img.'</picture>');
        }
    }

    return new HtmlString($img);
}

function icon(string $name, string $class = 'icon'): HtmlString
{
    static $icons = null;
    $icons ??= require resource_path('icons.php');
    $path = $icons[$name] ?? $icons['dot'];

    return new HtmlString('<svg class="'.e($class).'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$path.'</svg>');
}

/** Honeypot + signed time-trap fields for public forms. */
function form_guard(): HtmlString
{
    return new HtmlString('<div class="hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>'
        .'<input type="hidden" name="_ts" value="'.e(SpamGuard::stamp()).'">');
}

function admin(): ?Admin
{
    return Auth::guard('admin')->user();
}

function admin_can(string $permission): bool
{
    return (bool) admin()?->hasPermission($permission);
}

function error_for(string $field): ?string
{
    $bag = session('errors');

    return $bag ? $bag->first($field) ?: null : null;
}

// ---------------------------------------------------------------------------
// Admin form helpers (English UI). Values fall back to old input after a failed save.
// ---------------------------------------------------------------------------

function fv(string $name, mixed $value): mixed
{
    $old = session()->getOldInput();

    return is_array($old) && $old !== [] && array_key_exists($name, $old) ? $old[$name] : $value;
}

function attrs(array $a): string
{
    $out = '';
    foreach ($a as $k => $v) {
        if ($v === false || $v === null) {
            continue;
        }
        $out .= ' '.$k.($v === true ? '' : '="'.e($v).'"');
    }

    return $out;
}

function field_id(string $name): string
{
    return 'f_'.preg_replace('/\W/', '_', $name);
}

function f_label(string $id, string $label, ?string $hint): string
{
    return '<label for="'.$id.'">'.e($label).($hint ? ' <span class="hint">'.e($hint).'</span>' : '').'</label>';
}

function f_error(string $name): string
{
    $err = error_for($name);

    return $err ? '<span class="error">'.e($err).'</span>' : '';
}

function f_text(string $name, string $label, mixed $value = '', array $a = [], ?string $hint = null): HtmlString
{
    $type = $a['type'] ?? 'text';
    unset($a['type']);
    $id = field_id($name);
    $invalid = error_for($name) ? ' class="is-invalid"' : '';

    return new HtmlString('<div class="field">'.f_label($id, $label, $hint)
        .'<input type="'.e($type).'" id="'.$id.'" name="'.e($name).'" value="'.e((string) fv($name, $value)).'"'.attrs($a).$invalid.'>'
        .f_error($name).'</div>');
}

function f_textarea(string $name, string $label, mixed $value = '', int $rows = 4, ?string $hint = null, array $a = []): HtmlString
{
    $id = field_id($name);
    $invalid = error_for($name) ? ' class="is-invalid"' : '';

    return new HtmlString('<div class="field">'.f_label($id, $label, $hint)
        .'<textarea id="'.$id.'" name="'.e($name).'" rows="'.$rows.'"'.attrs($a).$invalid.'>'.e((string) fv($name, $value)).'</textarea>'
        .f_error($name).'</div>');
}

function f_select(string $name, string $label, array $options, mixed $value = '', ?string $hint = null, array $a = []): HtmlString
{
    $current = (string) fv($name, $value);
    $id = field_id($name);
    $html = '<div class="field">'.f_label($id, $label, $hint).'<select id="'.$id.'" name="'.e($name).'"'.attrs($a).'>';
    foreach ($options as $k => $v) {
        if (is_array($v)) {
            $html .= '<optgroup label="'.e((string) $k).'">';
            foreach ($v as $kk => $vv) {
                $html .= '<option value="'.e((string) $kk).'"'.((string) $kk === $current ? ' selected' : '').'>'.e((string) $vv).'</option>';
            }
            $html .= '</optgroup>';
        } else {
            $html .= '<option value="'.e((string) $k).'"'.((string) $k === $current ? ' selected' : '').'>'.e((string) $v).'</option>';
        }
    }

    return new HtmlString($html.'</select>'.f_error($name).'</div>');
}

function f_switch(string $name, string $label, bool $checked, ?string $hint = null): HtmlString
{
    $checked = (bool) fv($name, $checked);

    return new HtmlString('<div class="field"><input type="hidden" name="'.e($name).'" value="0"><label class="switch"><input type="checkbox" name="'.e($name).'" value="1"'.($checked ? ' checked' : '').'> '.e($label).'</label>'.($hint ? '<span class="hint">'.e($hint).'</span>' : '').'</div>');
}

function f_image(string $name, string $label, ?string $value, ?string $hint = null): HtmlString
{
    $value = (string) fv($name, $value);
    $preview = $value !== '' ? media_variant($value, 'thumb') : '';

    return new HtmlString('<div class="field" x-data="imageField('.e(json_encode($value)).', '.e(json_encode($preview)).')"><span class="label">'.e($label).($hint ? ' <span class="hint">'.e($hint).'</span>' : '').'</span>'
        .'<div class="image-field"><div class="image-preview"><template x-if="preview"><img :src="preview" alt=""></template><template x-if="!preview">'.icon('image').'</template></div>'
        .'<input type="hidden" name="'.e($name).'" :value="value"><div class="btn-row"><button type="button" class="btn btn-light btn-sm" @click="choose()">'.icon('image', 'icon icon-sm').' Choose</button><button type="button" class="btn btn-ghost btn-sm" x-show="value" @click="clear()">Remove</button></div></div></div>');
}

function f_editor(string $name, string $label, ?string $value, ?string $hint = null, bool $small = false): HtmlString
{
    return new HtmlString('<div class="field"><span class="label">'.e($label).($hint ? ' <span class="hint">'.e($hint).'</span>' : '').'</span><div data-editor class="'.($small ? 'is-small' : '').'"><textarea name="'.e($name).'">'.e((string) fv($name, $value)).'</textarea></div>'.f_error($name).'</div>');
}

function pill(string $status, ?string $label = null): HtmlString
{
    return new HtmlString('<span class="pill pill-'.e($status).'">'.e($label ?? ucfirst(str_replace('_', ' ', $status))).'</span>');
}

function quill_assets(): HtmlString
{
    return new HtmlString('<link rel="stylesheet" href="'.vasset('vendor/quill.snow.css').'"><script src="'.vasset('vendor/quill.min.js').'"></script>');
}

if (! function_exists('favicon_url')) {
    /** Favicon: the uploaded favicon, else the company logo, else the built-in icon. */
    function favicon_url(): string
    {
        $f = \App\Services\Settings::get('favicon') ?: \App\Services\Settings::get('company_logo');

        return $f ? media_url($f) : vasset('img/favicon.svg');
    }
}

if (! function_exists('admin_mark')) {
    /** Square brand mark for the admin: the company logo on a cream tile, or the sun icon. */
    function admin_mark(): string
    {
        $logo = \App\Services\Settings::get('company_logo');
        if ($logo) {
            return '<span class="sb-mark has-logo"><img src="'.e(media_url($logo)).'" alt=""></span>';
        }

        return '<span class="sb-mark">'.icon('sun').'</span>';
    }
}
