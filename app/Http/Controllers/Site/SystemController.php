<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Page;
use App\Models\Tour;
use App\Services\Analytics;
use App\Services\Settings;
use App\Support\SpamGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SystemController extends Controller
{
    /** The quote popup fetches a token only when opened, so normal page views set no cookie. */
    public function csrf(Request $r): JsonResponse
    {
        return response()->json(['token' => $r->session()->token(), 'stamp' => SpamGuard::stamp(), 'sk' => random_token(16)])
            ->header('Cache-Control', 'no-store');
    }

    /** Cookie-free analytics beacon (see App\Services\Analytics). */
    public function beacon(Request $r): Response
    {
        try {
            $payload = json_decode((string) $r->input('d', ''), true);
            Analytics::track($r, is_array($payload) ? $payload : $r->all());
        } catch (\Throwable) {
            // analytics must never break the site
        }

        return response()->noContent();
    }

    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', 3600, function () {
            $urls = [['loc' => url('/'), 'pri' => '1.0', 'mod' => null]];
            foreach (['ausfluege', 'safaris', 'spirituelle-reisen', 'touren', 'reiseziele', 'blog', 'bewertungen', 'haeufige-fragen', 'kontakt'] as $p) {
                $urls[] = ['loc' => url($p), 'pri' => '0.8', 'mod' => null];
            }
            foreach (Tour::query()->public()->get(['slug', 'updated_at']) as $t) {
                $urls[] = ['loc' => route('tours.show', $t->slug), 'pri' => '0.9', 'mod' => $t->updated_at];
            }
            foreach (Category::query()->where('is_visible', true)->where('slug', '<>', 'spirituelle-reisen')->get(['slug', 'updated_at']) as $c) {
                $urls[] = ['loc' => route('tours.category', $c->slug), 'pri' => '0.7', 'mod' => $c->updated_at];
            }
            foreach (Destination::query()->where('is_published', true)->get(['slug', 'updated_at']) as $d) {
                $urls[] = ['loc' => route('destinations.show', $d->slug), 'pri' => '0.7', 'mod' => $d->updated_at];
            }
            foreach (BlogPost::query()->live()->get(['slug', 'updated_at']) as $p) {
                $urls[] = ['loc' => route('blog.show', $p->slug), 'pri' => '0.6', 'mod' => $p->updated_at];
            }
            foreach (Page::query()->where('status', 'published')->where('slug', '<>', 'startseite')->get(['slug', 'updated_at']) as $p) {
                $urls[] = ['loc' => url($p->slug), 'pri' => '0.4', 'mod' => $p->updated_at];
            }
            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
            foreach ($urls as $u) {
                $out .= '  <url><loc>'.e($u['loc']).'</loc>'.($u['mod'] ? '<lastmod>'.$u['mod']->format('Y-m-d').'</lastmod>' : '').'<priority>'.$u['pri']."</priority></url>\n";
            }

            return $out.'</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public const AI_CRAWLERS = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'Bingbot'];

    /**
     * /llms.txt – a plain Markdown overview for AI assistants (llmstxt.org convention).
     * Built only from real data: settings, published pages and verified tours.
     */
    public function llms(): Response
    {
        $txt = Cache::remember('llms.txt', 3600, function () {
            $name = Settings::companyName();
            $out = ['# '.$name, '', '> '.(Settings::get('company_description') ?: Settings::get('company_tagline')), ''];
            $out[] = 'Website language: German (de-DE). Private excursions on Zanzibar, safaris in mainland Tanzania and cultural / spiritual tours. Bookings are requests that the team confirms personally; prices depend on group size and are shown on each tour page or given on request.';
            $out[] = '';
            $contact = array_filter(['E-Mail' => Settings::get('company_email'), 'Telefon' => Settings::get('company_phone'), 'WhatsApp' => Settings::get('whatsapp_number'), 'Adresse' => str_replace("\n", ', ', (string) Settings::get('company_address'))]);
            if ($contact) {
                $out[] = '## Kontakt';
                foreach ($contact as $k => $v) {
                    $out[] = '- '.$k.': '.$v;
                }
                $out[] = '';
            }
            $out[] = '## Hauptseiten';
            foreach (['Ausflüge auf Sansibar' => 'ausfluege', 'Safaris in Tansania' => 'safaris', 'Spirituelle Reisen' => 'spirituelle-reisen', 'Alle Touren' => 'touren', 'Reiseziele' => 'reiseziele', 'Häufige Fragen' => 'haeufige-fragen', 'Bewertungen' => 'bewertungen', 'Blog' => 'blog', 'Kontakt' => 'kontakt'] as $label => $path) {
                $out[] = '- ['.$label.']('.url($path).')';
            }
            foreach (Page::query()->where('status', 'published')->whereNotIn('slug', ['startseite'])->orderBy('title')->get(['title', 'slug', 'intro']) as $p) {
                $out[] = '- ['.$p->title.']('.url($p->slug).')'.($p->intro ? ': '.str_limit($p->intro, 140) : '');
            }
            $tours = Tour::query()->public()->with('tiers')->orderBy('tour_type')->orderBy('title')->get();
            if ($tours->isNotEmpty()) {
                $out[] = '';
                $out[] = '## Touren und Safaris';
                foreach ($tours as $t) {
                    $out[] = '- ['.$t->title.']('.route('tours.show', $t->slug).'): '.str_limit($t->summary, 160).' Dauer: '.($t->duration ?: 'auf Anfrage').'. Preis: '.$t->price_label.'.';
                }
            }
            $posts = BlogPost::query()->live()->orderByDesc('published_at')->limit(10)->get(['title', 'slug']);
            if ($posts->isNotEmpty()) {
                $out[] = '';
                $out[] = '## Reiseratgeber';
                foreach ($posts as $p) {
                    $out[] = '- ['.$p->title.']('.route('blog.show', $p->slug).')';
                }
            }

            return implode("\n", $out)."\n";
        });

        return response($txt, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        if (! app()->isProduction()) {
            $lines[] = 'Disallow: /';
        } elseif (Settings::get('maintenance_mode') === '1') {
            $lines[] = 'Disallow:';
        } else {
            $private = ['Disallow: /admin', 'Disallow: /buchen', 'Disallow: /buchung', 'Disallow: /api/'];
            array_push($lines, ...$private);
            // AI search and assistant crawlers are explicitly welcome, so tools like ChatGPT,
            // Claude, Perplexity and Google's AI features can find and describe the site.
            $lines[] = '';
            foreach (self::AI_CRAWLERS as $bot) {
                $lines[] = 'User-agent: '.$bot;
            }
            array_push($lines, 'Allow: /', ...$private);
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.route('sitemap');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
