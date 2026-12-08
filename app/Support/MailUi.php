<?php

namespace App\Support;

use App\Models\Booking;
use Illuminate\Support\HtmlString;

/** Inline-styled building blocks for the branded HTML emails (email clients ignore <style>). */
final class MailUi
{
    public static function h1(string $t): HtmlString
    {
        return new HtmlString('<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;color:#ba6827;">'.e($t).'</h1>');
    }

    public static function button(string $url, string $label): HtmlString
    {
        return new HtmlString('<table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0;"><tr><td style="background:#ba6827;border-radius:6px;"><a href="'.e($url).'" style="display:inline-block;padding:13px 26px;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;">'.e($label).'</a></td></tr></table>');
    }

    public static function table(array $rows): HtmlString
    {
        $html = '<table role="presentation" class="kv" width="100%" cellpadding="0" cellspacing="0" style="margin:18px 0;border:1px solid #ecdfd3;border-radius:10px;border-collapse:separate;">';
        $i = 0;
        foreach ($rows as $k => $v) {
            if ($v === null || $v === '') {
                continue;
            }
            $bg = $i++ % 2 ? '#ffffff' : '#fdf6f1';
            $html .= '<tr><td style="padding:10px 14px;background:'.$bg.';color:#6f6660;width:38%;vertical-align:top;font-size:14px;">'.e($k).'</td><td style="padding:10px 14px;background:'.$bg.';font-size:14px;font-weight:bold;color:#252525;">'.nl2br(e((string) $v)).'</td></tr>';
        }

        return new HtmlString($html.'</table>');
    }

    /** $html is trusted markup written in the templates. */
    public static function note(string $html): HtmlString
    {
        return new HtmlString('<p style="margin:18px 0;padding:14px 16px;background:#fff0e6;border-radius:8px;font-size:14px;color:#3a3431;">'.$html.'</p>');
    }

    public static function bookingRows(Booking $b, bool $de = true): array
    {
        $opts = (array) $b->options;

        return $de ? [
            'Buchungsnummer' => $b->reference,
            'Erlebnis' => $b->tour_title,
            'Reisedatum' => de_date($b->travel_date),
            'Teilnehmer' => (string) $b->participants,
            'Zusatzoptionen' => $opts ? implode(', ', array_column($opts, 'name')) : 'Keine',
            'Geschätzter Preis' => $b->estimated_total !== null ? money($b->estimated_total) : 'Preis auf Anfrage',
        ] : [
            'Reference' => $b->reference,
            'Experience' => $b->tour_title,
            'Travel date' => en_date($b->travel_date),
            'Participants' => (string) $b->participants,
            'Options' => $opts ? implode(', ', array_map(fn ($o) => $o['name'].' ('.money_en($o['total']).')', $opts)) : 'None',
            'Estimated total' => $b->estimated_total !== null ? money_en($b->estimated_total) : 'Price on request',
        ];
    }
}
