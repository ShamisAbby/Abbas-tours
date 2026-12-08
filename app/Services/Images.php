<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;

/**
 * Upload pipeline: validates real image content, re-encodes (removing EXIF/GPS metadata),
 * resizes, writes -medium / -thumb variants and WebP copies where the server supports it.
 */
final class Images
{
    private const ALLOWED = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];

    /** @return array{ok:bool, error?:string, media?:Media} */
    public static function upload(UploadedFile $file, ?int $adminId = null, string $alt = ''): array
    {
        if (! $file->isValid()) {
            return ['ok' => false, 'error' => self::uploadError($file->getError())];
        }
        $maxBytes = (int) config('site.uploads.max_mb', 12) * 1024 * 1024;
        if ((int) $file->getSize() > $maxBytes) {
            return ['ok' => false, 'error' => 'File is larger than '.config('site.uploads.max_mb').' MB.'];
        }
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! isset(self::ALLOWED[$info[2]])) {
            return ['ok' => false, 'error' => 'Only JPG, PNG, WebP or GIF images are allowed.'];
        }

        return self::store((string) file_get_contents($file->getRealPath()), $file->getClientOriginalName(), $adminId, $alt);
    }

    public static function store(string $bytes, string $originalName, ?int $adminId = null, string $alt = ''): array
    {
        $src = @imagecreatefromstring($bytes);
        $info = @getimagesizefromstring($bytes);
        if (!$src || !$info) {
            return ['ok' => false, 'error' => 'The image could not be processed.'];
        }
        $ext = self::ALLOWED[$info[2]] ?? 'jpg';
        if ($ext === 'gif' || $ext === 'webp') {
            $ext = self::hasAlpha($src) ? 'png' : 'jpg';
        }
        if ($ext === 'jpg') {
            $src = self::orient($src, $bytes);
        }
        $subdir = date('Y/m');
        $dir = public_path('uploads/'.$subdir);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            return ['ok' => false, 'error' => 'Upload folder is not writable.'];
        }
        $base = substr(slugify(pathinfo($originalName, PATHINFO_FILENAME)), 0, 60) . '-' . bin2hex(random_bytes(3));
        $main = self::resize($src, (int) config('site.uploads.max_width', 2400));
        self::write($main, "$dir/$base.$ext", $ext);
        $webp = function_exists('imagewebp');
        if ($webp) {
            self::write($main, "$dir/$base.webp", 'webp');
        }
        foreach (['medium' => (int) config('site.uploads.medium_width', 1280), 'thumb' => (int) config('site.uploads.thumb_width', 640)] as $variant => $width) {
            $img = self::resize($src, $width);
            self::write($img, "$dir/$base-$variant.$ext", $ext);
            if ($webp) {
                self::write($img, "$dir/$base-$variant.webp", 'webp');
            }
        }
        $path = "$subdir/$base.$ext";
        $media = Media::query()->create([
            'path' => $path, 'original_name' => mb_substr($originalName, 0, 250), 'mime' => $ext === 'png' ? 'image/png' : 'image/jpeg',
            'size' => (int) filesize("$dir/$base.$ext"), 'width' => imagesx($main), 'height' => imagesy($main),
            'alt' => $alt !== '' ? $alt : null, 'has_webp' => $webp, 'uploaded_by' => $adminId,
        ]);

        return ['ok' => true, 'media' => $media];
    }

    /** Deletes the file and all its variants. Only touches files inside public/uploads. */
    public static function delete(Media $media): void
    {
        $root = realpath(public_path('uploads'));
        $info = pathinfo($media->path);
        $base = public_path('uploads/'.$info['dirname'].'/'.$info['filename']);
        foreach (['', '-medium', '-thumb'] as $suffix) {
            foreach ([$info['extension'] ?? 'jpg', 'webp'] as $e) {
                $f = realpath("$base$suffix.$e");
                if ($f && $root && str_starts_with($f, $root)) {
                    @unlink($f);
                }
            }
        }
        $media->delete();
    }

    private static function resize(\GdImage $src, int $maxWidth): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $nw = min($w, $maxWidth);
        $nh = (int) round($h * $nw / $w);
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $dst;
    }

    private static function write(\GdImage $img, string $file, string $ext): void
    {
        imageinterlace($img, $ext === 'jpg');
        match ($ext) {
            'png' => imagepng($img, $file, 7),
            'webp' => imagewebp($img, $file, 80),
            default => imagejpeg($img, $file, 82),
        };
    }

    private static function hasAlpha(\GdImage $img): bool
    {
        $w = imagesx($img);
        $h = imagesy($img);
        for ($x = 0; $x < $w; $x += max(1, (int) ($w / 20))) {
            for ($y = 0; $y < $h; $y += max(1, (int) ($h / 20))) {
                if (((imagecolorat($img, $x, $y) >> 24) & 0x7F) > 0) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function orient(\GdImage $img, string $bytes): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($bytes));
        return match ((int) ($exif['Orientation'] ?? 1)) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => $img,
        };
    }

    private static function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file exceeds the server upload limit.',
            UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_FILE => 'No file was selected.',
            default => 'Upload failed (code ' . $code . ').',
        };
    }
}
