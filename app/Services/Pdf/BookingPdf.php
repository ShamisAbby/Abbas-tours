<?php

namespace App\Services\Pdf;

use App\Models\Booking;
use App\Services\Settings;

/** German booking confirmation PDF, branded with the company settings. */
final class BookingPdf
{
    public static function generate(Booking $b): string
    {
        $brand = PdfDocument::hex('#ba6827');
        $cream = PdfDocument::hex('#fff0e6');
        $dark = PdfDocument::hex('#252525');
        $muted = [110, 104, 98];
        $pdf = new PdfDocument();
        $pdf->addPage();
        $W = PdfDocument::W;
        $L = 48;
        $R = $W - 48;

        // Header band
        $pdf->rect(0, 0, $W, 118, $brand);
        $logo = self::logoJpeg();
        $company = Settings::companyName();
        if ($logo) {
            $pdf->rect($L - 6, 26, 138, 66, [255, 255, 255]);
            $pdf->jpeg($logo, $L, 32, 126, 54);
        } else {
            $pdf->text($L, 62, $company, 20, true, [255, 255, 255]);
        }
        $pdf->text($R, 54, 'BUCHUNGSBESTÄTIGUNG', 15, true, [255, 255, 255], 'right');
        $pdf->text($R, 74, 'Buchungsnummer: ' . $b['reference'], 10.5, false, [255, 240, 230], 'right');
        $pdf->text($R, 90, 'Ausgestellt am: ' . de_date(now()), 10.5, false, [255, 240, 230], 'right');

        $y = 158;
        $pdf->text($L, $y, 'Sehr geehrte/r ' . $b['customer_name'] . ',', 11, true, $dark);
        $y = $pdf->paragraph($L, $y + 20, $R - $L, 'vielen Dank für Ihre Buchung. Hiermit bestätigen wir verbindlich das folgende Erlebnis. Bitte halten Sie diese Bestätigung am Reisetag bereit.', 10.5, false, $muted);

        // Trip details
        $y += 10;
        $pdf->rect($L, $y, $R - $L, 26, $cream);
        $pdf->text($L + 12, $y + 17, 'REISEDETAILS', 9.5, true, $brand);
        $y += 44;
        $opts = json_list($b['options']);
        $rows = [
            'Erlebnis' => $b['tour_title'],
            'Reisedatum' => de_date($b['travel_date']),
            'Teilnehmer' => $b['participants'] . ' ' . ((int) $b['participants'] === 1 ? 'Person' : 'Personen'),
            'Zusatzoptionen' => $opts ? implode(', ', array_column($opts, 'name')) : 'Keine',
        ];
        if (!empty($b['requirements'])) {
            $rows['Besondere Anforderungen'] = $b['requirements'];
        }
        foreach ($rows as $label => $value) {
            $pdf->text($L + 12, $y, $label, 10, true, $dark);
            $y = max($y + 18, $pdf->paragraph($L + 170, $y, $R - $L - 182, (string) $value, 10, false, $dark));
            $pdf->line($L, $y - 8, $R, $y - 8, [236, 226, 216]);
            $y += 6;
        }

        // Customer
        $y += 12;
        $pdf->rect($L, $y, $R - $L, 26, $cream);
        $pdf->text($L + 12, $y + 17, 'KUNDENDATEN', 9.5, true, $brand);
        $y += 44;
        foreach (['Name' => $b['customer_name'], 'E-Mail' => $b['email'], 'Telefon' => $b['phone'], 'Land' => $b['country']] as $label => $value) {
            $pdf->text($L + 12, $y, $label, 10, true, $dark);
            $pdf->text($L + 170, $y, (string) $value, 10, false, $dark);
            $y += 20;
        }

        // Price
        $y += 10;
        $pdf->rect($L, $y, $R - $L, 26, $cream);
        $pdf->text($L + 12, $y + 17, 'PREIS', 9.5, true, $brand);
        $y += 44;
        if ($b['base_total'] !== null && (float) $b['base_total'] > 0) {
            $pdf->text($L + 12, $y, 'Grundpreis (' . $b['participants'] . ' Teilnehmer)', 10, false, $dark);
            $pdf->text($R - 12, $y, money($b['base_total']), 10, false, $dark, 'right');
            $y += 18;
        }
        foreach ($opts as $o) {
            $pdf->text($L + 12, $y, $o['name'], 10, false, $dark);
            $pdf->text($R - 12, $y, money($o['total']), 10, false, $dark, 'right');
            $y += 18;
        }
        $pdf->line($L, $y - 4, $R, $y - 4, $brand, 1);
        $y += 14;
        $pdf->text($L + 12, $y, 'Gesamtpreis', 12, true, $dark);
        $total = ($b['estimated_total'] !== null && (float) $b['estimated_total'] > 0) ? money($b['estimated_total']) : 'Wird separat mitgeteilt';
        $pdf->text($R - 12, $y, $total, 12, true, $brand, 'right');
        $y += 30;

        $y = $pdf->paragraph($L, $y, $R - $L, 'Hinweis: Zahlungs- und Stornierungsbedingungen gemäß unseren Allgemeinen Geschäftsbedingungen.', 9, false, $muted);
        $y = $pdf->paragraph($L, $y, $R - $L, 'Status Ihrer Buchung jederzeit online prüfen: ' . url('buchung/status'), 9, false, $muted);

        // Footer with company details
        $fy = PdfDocument::H - 92;
        $pdf->line($L, $fy, $R, $fy, [236, 226, 216]);
        $pdf->text($L, $fy + 20, $company, 10, true, $dark);
        $details = array_filter([
            Settings::get('company_address'),
            trim(implode('  ·  ', array_filter([Settings::get('company_phone') ? 'Tel. ' . Settings::get('company_phone') : '', Settings::get('company_email'), parse_url((string) config('app.url'), PHP_URL_HOST)]))),
            Settings::get('company_registration'),
        ]);
        $ly = $fy + 36;
        foreach ($details as $line) {
            $pdf->text($L, $ly, str_replace("\n", ', ', (string) $line), 8.5, false, $muted);
            $ly += 13;
        }

        return $pdf->output('Buchungsbestätigung ' . $b['reference']);
    }

    /** Company logo converted to JPEG (PDF embeds JPEG natively). */
    private static function logoJpeg(): ?string
    {
        $logo = (string) Settings::get('company_logo', '');
        $file = $logo !== '' ? public_path('uploads/' . $logo) : '';
        if ($file === '' || !is_file($file) || !function_exists('imagecreatefromstring')) {
            return null;
        }
        $src = @imagecreatefromstring((string) file_get_contents($file));
        if (!$src) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $targetW = 504;
        $targetH = 216;
        $canvas = imagecreatetruecolor($targetW, $targetH);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        $scale = min($targetW / $w, $targetH / $h);
        $nw = (int) ($w * $scale);
        $nh = (int) ($h * $scale);
        imagecopyresampled($canvas, $src, (int) (($targetW - $nw) / 2), (int) (($targetH - $nh) / 2), 0, 0, $w, $h, $nw, $nh);
        ob_start();
        imagejpeg($canvas, null, 90);
        return (string) ob_get_clean();
    }
}
