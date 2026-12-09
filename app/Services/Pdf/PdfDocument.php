<?php

namespace App\Services\Pdf;

/**
 * Small, dependency-free PDF writer: A4 pages, Helvetica / Helvetica-Bold (WinAnsi,
 * so German umlauts, ß and € render correctly), filled rectangles, lines and JPEG images.
 * Coordinates are in points with the origin at the TOP-LEFT of the page.
 */
final class PdfDocument
{
    public const W = 595.28;

    public const H = 841.89;

    private array $pages = [];

    private int $current = -1;

    private array $images = [];

    private const WIDTHS = [
        'F1' => [278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584],
        'F2' => [278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611, 975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556, 333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584],
    ];

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->current = count($this->pages) - 1;
    }

    private function out(string $s): void
    {
        $this->pages[$this->current] .= $s."\n";
    }

    private static function rgb(array $c): string
    {
        return sprintf('%.3F %.3F %.3F', $c[0] / 255, $c[1] / 255, $c[2] / 255);
    }

    public static function hex(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    public function rect(float $x, float $y, float $w, float $h, array $fill): void
    {
        $this->out(self::rgb($fill).' rg '.sprintf('%.2F %.2F %.2F %.2F re f', $x, self::H - $y - $h, $w, $h));
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $color = [220, 220, 220], float $width = 0.8): void
    {
        $this->out(sprintf('%s RG %.2F w %.2F %.2F m %.2F %.2F l S', self::rgb($color), $width, $x1, self::H - $y1, $x2, self::H - $y2));
    }

    public function text(float $x, float $y, string $text, float $size = 10, bool $bold = false, array $color = [37, 37, 37], string $align = 'left'): void
    {
        $font = $bold ? 'F2' : 'F1';
        $enc = self::encode($text);
        if ($align !== 'left') {
            $w = $this->width($text, $size, $bold);
            $x = $align === 'right' ? $x - $w : $x - $w / 2;
        }
        $this->out(sprintf('BT /%s %.2F Tf %s rg %.2F %.2F Td (%s) Tj ET', $font, $size, self::rgb($color), $x, self::H - $y, self::escape($enc)));
    }

    /** Draws word-wrapped text and returns the y position after the last line. */
    public function paragraph(float $x, float $y, float $maxWidth, string $text, float $size = 10, bool $bold = false, array $color = [37, 37, 37], float $lineHeight = 1.45): float
    {
        foreach (preg_split('/\r\n|\r|\n/', $text) as $para) {
            $line = '';
            foreach (preg_split('/\s+/', trim($para)) as $word) {
                $try = $line === '' ? $word : $line.' '.$word;
                if ($line !== '' && $this->width($try, $size, $bold) > $maxWidth) {
                    $this->text($x, $y, $line, $size, $bold, $color);
                    $y += $size * $lineHeight;
                    $line = $word;
                } else {
                    $line = $try;
                }
            }
            if ($line !== '') {
                $this->text($x, $y, $line, $size, $bold, $color);
            }
            $y += $size * $lineHeight;
        }

        return $y;
    }

    public function width(string $text, float $size, bool $bold = false): float
    {
        $widths = self::WIDTHS[$bold ? 'F2' : 'F1'];
        $total = 0;
        $fallback = ['ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'Ä' => 'A', 'Ö' => 'O', 'Ü' => 'U', 'ß' => 'B', 'é' => 'e', 'è' => 'e', 'á' => 'a', '€' => '0', '–' => '-', '—' => 'M', '’' => "'", '“' => '"', '”' => '"', '„' => ',', '•' => '-', '…' => 'M'];
        foreach (mb_str_split($text) as $ch) {
            $ch = $fallback[$ch] ?? $ch;
            $code = ord($ch[0]);
            $total += ($code >= 32 && $code <= 126 && strlen($ch) === 1) ? $widths[$code - 32] : 556;
        }

        return $total * $size / 1000;
    }

    /** Embed a JPEG (bytes). Other formats should be converted with GD before calling. */
    public function jpeg(string $bytes, float $x, float $y, float $w, ?float $h = null): void
    {
        $info = @getimagesizefromstring($bytes);
        if (! $info || $info[2] !== IMAGETYPE_JPEG) {
            return;
        }
        $h ??= $w * $info[1] / $info[0];
        $name = 'Im'.(count($this->images) + 1);
        $this->images[$name] = ['data' => $bytes, 'w' => $info[0], 'h' => $info[1], 'cs' => ($info['channels'] ?? 3) === 1 ? 'DeviceGray' : (($info['channels'] ?? 3) === 4 ? 'DeviceCMYK' : 'DeviceRGB')];
        $this->out(sprintf('q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q', $w, $h, $x, self::H - $y - $h, $name));
    }

    private static function encode(string $text): string
    {
        $out = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);

        return $out === false ? preg_replace('/[^\x20-\x7E]/', '?', $text) : $out;
    }

    private static function escape(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ''], $s);
    }

    public function output(string $title = 'Document'): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $next = 5;
        $xobjects = '';
        foreach ($this->images as $name => $img) {
            $objects[$next] = ['dict' => sprintf('<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /%s /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>', $img['w'], $img['h'], $img['cs'], strlen($img['data'])), 'stream' => $img['data']];
            $xobjects .= '/'.$name.' '.$next.' 0 R ';
            $next++;
        }
        $resources = '<< /Font << /F1 3 0 R /F2 4 0 R >>'.($xobjects ? ' /XObject << '.$xobjects.'>>' : '').' >>';
        $kids = [];
        foreach ($this->pages as $content) {
            $contentId = $next++;
            $pageId = $next++;
            $stream = gzcompress($content);
            $objects[$contentId] = ['dict' => '<< /Length '.strlen($stream).' /Filter /FlateDecode >>', 'stream' => $stream];
            $objects[$pageId] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources %s /Contents %d 0 R >>', self::W, self::H, $resources, $contentId);
            $kids[] = $pageId.' 0 R';
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';
        $infoId = $next;
        $objects[$infoId] = '<< /Title ('.self::escape(self::encode($title)).') /Producer (Tour Booking System) /CreationDate (D:'.date('YmdHis').') >>';

        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $obj) {
            $offsets[$id] = strlen($pdf);
            if (is_array($obj)) {
                $pdf .= $id." 0 obj\n".$obj['dict']."\nstream\n".$obj['stream']."\nendstream\nendobj\n";
            } else {
                $pdf .= $id." 0 obj\n".$obj."\nendobj\n";
            }
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 ".($max + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= isset($offsets[$i]) ? sprintf("%010d 00000 n \n", $offsets[$i]) : "0000000000 65535 f \n";
        }
        $pdf .= "trailer\n<< /Size ".($max + 1).' /Root 1 0 R /Info '.$infoId." 0 R >>\nstartxref\n".$xref."\n%%EOF";

        return $pdf;
    }
}
