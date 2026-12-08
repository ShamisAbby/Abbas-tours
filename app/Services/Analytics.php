<?php

namespace App\Services;

use App\Models\Pageview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Privacy-friendly, cookie-free analytics.
 *  - No cookies, no localStorage, no fingerprinting scripts.
 *  - IP addresses are never stored. A visitor is counted with a hash of
 *    (daily random salt + IP + user agent); the salt is replaced every day and the old
 *    one discarded, so visitors cannot be recognised across days.
 *  - Country is ESTIMATED from the browser's time zone (no IP geolocation database),
 *    or taken from a CDN header (e.g. Cloudflare CF-IPCountry) when one is present.
 *  - Do-Not-Track / Global Privacy Control requests are respected (not counted).
 */
final class Analytics
{
    private const BOT = '/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|curl|wget|python|headless|lighthouse|pingdom|uptime/i';

    public const PAGE_TYPES = ['home', 'tour', 'post', 'page', 'listing', 'destination', 'booking', 'other'];

    public static function track(Request $r, array $payload): bool
    {
        $ua = (string) $r->userAgent();
        if ($ua === '' || preg_match(self::BOT, $ua) || $r->header('DNT') === '1' || $r->header('Sec-GPC') === '1') {
            return false;
        }
        $path = '/'.trim((string) parse_url((string) ($payload['p'] ?? '/'), PHP_URL_PATH), '/');
        if (str_starts_with($path, '/admin') || mb_strlen($path) > 250) {
            return false;
        }
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        $refHost = strtolower((string) parse_url((string) ($payload['r'] ?? ''), PHP_URL_HOST));
        $refHost = (string) preg_replace('/^www\./', '', $refHost);
        parse_str((string) parse_url((string) ($payload['p'] ?? ''), PHP_URL_QUERY), $qs);

        Pageview::query()->create([
            'day' => now()->toDateString(),
            'path' => $path,
            'page_type' => in_array($payload['t'] ?? '', self::PAGE_TYPES, true) ? $payload['t'] : 'other',
            'ref_id' => isset($payload['id']) && ctype_digit((string) $payload['id']) ? (int) $payload['id'] : null,
            'visitor_hash' => self::visitorHash($r),
            'source' => self::source($refHost, $host, $qs),
            'referrer_host' => $refHost !== '' && $refHost !== preg_replace('/^www\./', '', $host) ? mb_substr($refHost, 0, 150) : null,
            'device' => self::device($ua, (int) ($payload['w'] ?? 0)),
            'browser_lang' => self::lang((string) ($payload['l'] ?? $r->header('Accept-Language', ''))),
            'country' => self::country($r, (string) ($payload['tz'] ?? '')),
        ]);

        return true;
    }

    private static function visitorHash(Request $r): string
    {
        $today = now()->toDateString();
        $salt = (string) Settings::get('analytics_salt', '');
        if (Settings::get('analytics_salt_day', '') !== $today || $salt === '') {
            $salt = random_token(16);
            Settings::setMany(['analytics_salt' => $salt, 'analytics_salt_day' => $today]);
        }

        return hash('sha256', $salt.'|'.$r->ip().'|'.$r->userAgent());
    }

    public static function source(string $refHost, string $ownHost, array $qs = []): string
    {
        if (! empty($qs['utm_source']) || ! empty($qs['utm_campaign'])) {
            return 'campaign';
        }
        $own = preg_replace('/^www\./', '', $ownHost);
        if ($refHost === '') {
            return 'direct';
        }
        if ($refHost === $own) {
            return 'internal';
        }
        if (preg_match('/(^|\.)(google\.|bing\.|duckduckgo\.|ecosia\.|yahoo\.|qwant\.|startpage\.|yandex\.|baidu\.|search\.brave)/', $refHost)) {
            return 'search';
        }
        if (preg_match('/(facebook|instagram|t\.co$|twitter|x\.com|linkedin|pinterest|tiktok|youtube|whatsapp|reddit|threads)/', $refHost)) {
            return 'social';
        }
        if (preg_match('/(mail\.|outlook|gmx|web\.de|t-online)/', $refHost)) {
            return 'email';
        }

        return 'referral';
    }

    public static function device(string $ua, int $width): string
    {
        if (preg_match('/iPad|Tablet|Nexus 7|Nexus 10|SM-T|Kindle|Silk/i', $ua) || ($width >= 600 && $width < 1024 && preg_match('/Mobile|Android/i', $ua))) {
            return 'tablet';
        }
        if (preg_match('/Mobi|iPhone|Android.*Mobile|Opera Mini|IEMobile/i', $ua) || ($width > 0 && $width < 600)) {
            return 'mobile';
        }

        return 'desktop';
    }

    private static function lang(string $value): ?string
    {
        return preg_match('/^([a-zA-Z]{2})/', trim($value), $m) ? strtolower($m[1]) : null;
    }

    private static function country(Request $r, string $tz): ?string
    {
        $cdn = strtoupper((string) $r->header('CF-IPCountry', ''));
        if (preg_match('/^[A-Z]{2}$/', $cdn) && $cdn !== 'XX') {
            return $cdn;
        }

        return self::TZ_COUNTRY[$tz] ?? null;
    }

    // ---------- Reporting ----------

    /** @return array{0:string, 1:string, 2:string} from, to, label */
    public static function range(string $key, ?string $from = null, ?string $to = null): array
    {
        $today = now()->toDateString();

        return match ($key) {
            'today' => [$today, $today, 'Today'],
            '30d' => [now()->subDays(29)->toDateString(), $today, 'Last 30 days'],
            '12m' => [now()->subMonths(12)->addDay()->toDateString(), $today, 'Last 12 months'],
            'custom' => self::customRange($from, $to),
            default => [now()->subDays(6)->toDateString(), $today, 'Last 7 days'],
        };
    }

    private static function customRange(?string $from, ?string $to): array
    {
        $valid = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d);
        $from = $valid($from) ? $from : now()->subDays(6)->toDateString();
        $to = $valid($to) ? $to : now()->toDateString();
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to, en_date($from).' – '.en_date($to)];
    }

    private static function isSqlite(): bool
    {
        return DB::connection()->getDriverName() === 'sqlite';
    }

    private static function concat(string $a, string $b): string
    {
        return self::isSqlite() ? "($a || '|' || $b)" : "CONCAT($a, '|', $b)";
    }

    private static function month(string $col): string
    {
        return self::isSqlite() ? "strftime('%Y-%m', $col)" : "DATE_FORMAT($col, '%Y-%m')";
    }

    private static function rows(string $sql, array $bindings): array
    {
        return array_map(fn ($r) => (array) $r, DB::select($sql, $bindings));
    }

    public static function report(string $from, string $to): array
    {
        $w = 'day BETWEEN ? AND ?';
        $b = [$from, $to];
        $q = fn (string $sql, array $extra = []) => self::rows($sql, array_merge($b, $extra));
        $days = (strtotime($to) - strtotime($from)) / 86400 + 1;
        $byMonth = $days > 62;
        $dv = self::concat('day', 'visitor_hash');
        $pdv = self::concat('p.day', 'p.visitor_hash');
        $bucket = $byMonth ? self::month('day') : 'day';

        $series = [];
        foreach ($q("SELECT $bucket AS bucket, COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visitors FROM analytics_pageviews WHERE $w GROUP BY $bucket ORDER BY bucket") as $row) {
            $series[substr((string) $row['bucket'], 0, $byMonth ? 7 : 10)] = ['views' => (int) $row['views'], 'visitors' => (int) $row['visitors']];
        }
        // Fill gaps so the chart has a continuous axis.
        $filled = [];
        $cursor = strtotime($from);
        while ($cursor <= strtotime($to)) {
            $k = $byMonth ? date('Y-m', $cursor) : date('Y-m-d', $cursor);
            $filled[$k] = $series[$k] ?? ['views' => 0, 'visitors' => 0];
            $cursor = $byMonth ? strtotime('first day of next month', $cursor) : strtotime('+1 day', $cursor);
        }

        // Unique visitors = distinct per-day hashes (hashes cannot be linked across days by design).
        $visitors = (int) (DB::selectOne("SELECT COUNT(*) AS n FROM (SELECT DISTINCT day, visitor_hash FROM analytics_pageviews WHERE $w) x", $b)->n ?? 0);
        $views = Pageview::query()->whereBetween('day', $b)->count();

        $tourViews = $q("SELECT p.ref_id, t.title, t.slug, COUNT(*) AS views, COUNT(DISTINCT $pdv) AS visitors FROM analytics_pageviews p JOIN tours t ON t.id = p.ref_id WHERE p.page_type = 'tour' AND p.$w GROUP BY p.ref_id, t.title, t.slug ORDER BY views DESC LIMIT 10");
        $bookingCounts = DB::table('bookings')->whereBetween(DB::raw('DATE(created_at)'), $b)->selectRaw('tour_id, COUNT(*) AS n')->groupBy('tour_id')->pluck('n', 'tour_id');
        foreach ($tourViews as &$tv) {
            $tv['bookings'] = (int) ($bookingCounts[$tv['ref_id']] ?? 0);
            $tv['conversion'] = (int) $tv['visitors'] > 0 ? round($tv['bookings'] / (int) $tv['visitors'] * 100, 1) : 0;
        }
        unset($tv);

        return [
            'views' => $views,
            'visitors' => $visitors,
            'pages_per_visit' => $visitors ? round($views / $visitors, 1) : 0,
            'series' => $filled,
            'by_month' => $byMonth,
            'pages' => $q("SELECT path, COUNT(*) AS views FROM analytics_pageviews WHERE $w GROUP BY path ORDER BY views DESC LIMIT 12"),
            'tours' => $tourViews,
            'devices' => $q("SELECT device AS label, COUNT(DISTINCT $dv) AS n FROM analytics_pageviews WHERE $w GROUP BY device ORDER BY n DESC"),
            'languages' => $q("SELECT COALESCE(browser_lang, '?') AS label, COUNT(DISTINCT $dv) AS n FROM analytics_pageviews WHERE $w GROUP BY browser_lang ORDER BY n DESC LIMIT 10"),
            'sources' => $q("SELECT source AS label, COUNT(*) AS n FROM analytics_pageviews WHERE $w AND source <> 'internal' GROUP BY source ORDER BY n DESC"),
            'referrers' => $q("SELECT referrer_host AS label, COUNT(*) AS n FROM analytics_pageviews WHERE $w AND referrer_host IS NOT NULL GROUP BY referrer_host ORDER BY n DESC LIMIT 10"),
            'countries' => self::countries($from, $to),
        ];
    }

    public static function countries(string $from, string $to): array
    {
        $dv = self::concat('day', 'visitor_hash');
        $rows = self::rows("SELECT country, COUNT(DISTINCT $dv) AS visitors, COUNT(*) AS views FROM analytics_pageviews WHERE day BETWEEN ? AND ? GROUP BY country ORDER BY visitors DESC", [$from, $to]);
        foreach ($rows as &$r) {
            $r['name'] = $r['country'] ? (self::COUNTRY_NAMES[$r['country']] ?? $r['country']) : 'Unknown';
        }

        return $rows;
    }

    public static function onlineNow(): int
    {
        return (int) Pageview::query()->where('created_at', '>=', now()->subMinutes(5))->distinct()->count('visitor_hash');
    }

    /** Removes raw page-view rows older than 25 months (reports only need recent data). */
    public static function prune(): int
    {
        return Pageview::query()->where('day', '<', now()->subMonths(25)->toDateString())->delete();
    }

    public const TZ_COUNTRY = [
        'Europe/Berlin' => 'DE', 'Europe/Busingen' => 'DE', 'Europe/Vienna' => 'AT', 'Europe/Zurich' => 'CH', 'Europe/Vaduz' => 'LI', 'Europe/Luxembourg' => 'LU',
        'Europe/Amsterdam' => 'NL', 'Europe/Brussels' => 'BE', 'Europe/Paris' => 'FR', 'Europe/Monaco' => 'MC', 'Europe/London' => 'GB', 'Europe/Dublin' => 'IE',
        'Europe/Madrid' => 'ES', 'Atlantic/Canary' => 'ES', 'Europe/Lisbon' => 'PT', 'Europe/Rome' => 'IT', 'Europe/Malta' => 'MT', 'Europe/Copenhagen' => 'DK',
        'Europe/Stockholm' => 'SE', 'Europe/Oslo' => 'NO', 'Europe/Helsinki' => 'FI', 'Europe/Warsaw' => 'PL', 'Europe/Prague' => 'CZ', 'Europe/Bratislava' => 'SK',
        'Europe/Budapest' => 'HU', 'Europe/Ljubljana' => 'SI', 'Europe/Zagreb' => 'HR', 'Europe/Belgrade' => 'RS', 'Europe/Bucharest' => 'RO', 'Europe/Sofia' => 'BG',
        'Europe/Athens' => 'GR', 'Europe/Istanbul' => 'TR', 'Europe/Kiev' => 'UA', 'Europe/Kyiv' => 'UA', 'Europe/Riga' => 'LV', 'Europe/Vilnius' => 'LT', 'Europe/Tallinn' => 'EE',
        'Europe/Moscow' => 'RU', 'Asia/Nicosia' => 'CY', 'Europe/Andorra' => 'AD', 'Atlantic/Reykjavik' => 'IS',
        'Africa/Dar_es_Salaam' => 'TZ', 'Africa/Nairobi' => 'KE', 'Africa/Kampala' => 'UG', 'Africa/Kigali' => 'RW', 'Africa/Addis_Ababa' => 'ET', 'Africa/Johannesburg' => 'ZA',
        'Africa/Cairo' => 'EG', 'Africa/Lagos' => 'NG', 'Africa/Casablanca' => 'MA', 'Africa/Tunis' => 'TN', 'Africa/Accra' => 'GH', 'Indian/Mauritius' => 'MU', 'Indian/Mahe' => 'SC',
        'America/New_York' => 'US', 'America/Chicago' => 'US', 'America/Denver' => 'US', 'America/Los_Angeles' => 'US', 'America/Phoenix' => 'US', 'America/Anchorage' => 'US',
        'Pacific/Honolulu' => 'US', 'America/Detroit' => 'US', 'America/Toronto' => 'CA', 'America/Vancouver' => 'CA', 'America/Edmonton' => 'CA', 'America/Winnipeg' => 'CA',
        'America/Halifax' => 'CA', 'America/Mexico_City' => 'MX', 'America/Sao_Paulo' => 'BR', 'America/Argentina/Buenos_Aires' => 'AR', 'America/Santiago' => 'CL', 'America/Bogota' => 'CO', 'America/Lima' => 'PE',
        'Asia/Dubai' => 'AE', 'Asia/Muscat' => 'OM', 'Asia/Qatar' => 'QA', 'Asia/Riyadh' => 'SA', 'Asia/Kuwait' => 'KW', 'Asia/Bahrain' => 'BH', 'Asia/Jerusalem' => 'IL', 'Asia/Tel_Aviv' => 'IL',
        'Asia/Kolkata' => 'IN', 'Asia/Calcutta' => 'IN', 'Asia/Karachi' => 'PK', 'Asia/Dhaka' => 'BD', 'Asia/Bangkok' => 'TH', 'Asia/Singapore' => 'SG', 'Asia/Kuala_Lumpur' => 'MY',
        'Asia/Jakarta' => 'ID', 'Asia/Manila' => 'PH', 'Asia/Hong_Kong' => 'HK', 'Asia/Shanghai' => 'CN', 'Asia/Tokyo' => 'JP', 'Asia/Seoul' => 'KR', 'Asia/Taipei' => 'TW',
        'Australia/Sydney' => 'AU', 'Australia/Melbourne' => 'AU', 'Australia/Brisbane' => 'AU', 'Australia/Perth' => 'AU', 'Australia/Adelaide' => 'AU', 'Pacific/Auckland' => 'NZ',
    ];

    public const COUNTRY_NAMES = [
        'DE' => 'Germany', 'AT' => 'Austria', 'CH' => 'Switzerland', 'LI' => 'Liechtenstein', 'LU' => 'Luxembourg', 'NL' => 'Netherlands', 'BE' => 'Belgium', 'FR' => 'France',
        'MC' => 'Monaco', 'GB' => 'United Kingdom', 'IE' => 'Ireland', 'ES' => 'Spain', 'PT' => 'Portugal', 'IT' => 'Italy', 'MT' => 'Malta', 'DK' => 'Denmark', 'SE' => 'Sweden',
        'NO' => 'Norway', 'FI' => 'Finland', 'PL' => 'Poland', 'CZ' => 'Czechia', 'SK' => 'Slovakia', 'HU' => 'Hungary', 'SI' => 'Slovenia', 'HR' => 'Croatia', 'RS' => 'Serbia',
        'RO' => 'Romania', 'BG' => 'Bulgaria', 'GR' => 'Greece', 'TR' => 'Türkiye', 'UA' => 'Ukraine', 'LV' => 'Latvia', 'LT' => 'Lithuania', 'EE' => 'Estonia', 'RU' => 'Russia',
        'CY' => 'Cyprus', 'AD' => 'Andorra', 'IS' => 'Iceland', 'TZ' => 'Tanzania', 'KE' => 'Kenya', 'UG' => 'Uganda', 'RW' => 'Rwanda', 'ET' => 'Ethiopia', 'ZA' => 'South Africa',
        'EG' => 'Egypt', 'NG' => 'Nigeria', 'MA' => 'Morocco', 'TN' => 'Tunisia', 'GH' => 'Ghana', 'MU' => 'Mauritius', 'SC' => 'Seychelles', 'US' => 'United States', 'CA' => 'Canada',
        'MX' => 'Mexico', 'BR' => 'Brazil', 'AR' => 'Argentina', 'CL' => 'Chile', 'CO' => 'Colombia', 'PE' => 'Peru', 'AE' => 'United Arab Emirates', 'OM' => 'Oman', 'QA' => 'Qatar',
        'SA' => 'Saudi Arabia', 'KW' => 'Kuwait', 'BH' => 'Bahrain', 'IL' => 'Israel', 'IN' => 'India', 'PK' => 'Pakistan', 'BD' => 'Bangladesh', 'TH' => 'Thailand', 'SG' => 'Singapore',
        'MY' => 'Malaysia', 'ID' => 'Indonesia', 'PH' => 'Philippines', 'HK' => 'Hong Kong', 'CN' => 'China', 'JP' => 'Japan', 'KR' => 'South Korea', 'TW' => 'Taiwan',
        'AU' => 'Australia', 'NZ' => 'New Zealand',
    ];
}
