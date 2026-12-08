# SEO plan & Google Search Console

## What is implemented

| Area | Implementation |
|---|---|
| URLs | German, readable: `/ausfluege`, `/safaris`, `/spirituelle-reisen`, `/touren/<tour>`, `/kategorie/<…>`, `/reiseziele/<…>`, `/blog/<…>` – slugs editable; changing one creates a 301 redirect |
| Titles & descriptions | Unique per page; editable SEO title/description for tours, categories, destinations, articles and pages; sensible fallbacks |
| Canonical URLs | On every page; filtered/search listings are `noindex, follow` |
| Structured data | `TravelAgency` (organisation), `TouristTrip` (tours), `Offer` **only when a real price exists**, `BlogPosting`, `BreadcrumbList`, `FAQPage` (only where FAQs are visible) – no reviews/ratings markup is generated |
| Social | Open Graph + Twitter cards, default share image (settable) |
| Sitemap / robots | `/sitemap.xml` (published tours, categories, destinations, articles, pages – hidden items excluded), `/robots.txt` (blocks `/admin`, booking pages; blocks everything on non-production environments) |
| Content structure | One `<h1>` per page, logical headings, breadcrumbs, internal links (related tours, categories, destinations, blog → offer) |
| Images | `alt` texts editable everywhere, WebP + resized variants, lazy loading, `<picture>` |
| Speed / Core Web Vitals | Server-rendered HTML, no render-blocking third parties, self-hosted fonts with `font-display: swap` and preload, hero image `fetchpriority=high`, long cache headers, gzip |
| Mobile | Mobile-first responsive layout |
| Errors | Proper 404 page (status 404), redirect manager, maintenance = 503 + Retry-After |

## Keyword research

Approach: the keywords from the brief were expanded by checking current German Google results (December 2026) and the phrasing used by the pages that rank. **Search volumes were not available in this environment** – verify volumes and competition in Google Keyword Planner, and after launch use Search Console → *Performance* to see the real queries.

Observations from the results pages:

- „Sansibar Ausflüge“ / „private Tour“ queries are dominated by booking platforms (Musement, TUI, Headout, GuruWalk). A specialised local operator wins with **depth**: detailed tour pages, clear German content, real photos and FAQs.
- German-language safari operators rank with **price transparency** (tables for 1–6 travellers, „Was kostet eine Tansania-Safari?“ pages). The group-size price tables on our safari pages match this intent – fill them in from `Safaris.pdf`.
- Frequent modifiers: *privat*, *ab Sansibar*, *Tagessafari*, *mit Flug*, *Kosten/Preise*, *beste Reisezeit*, *deutschsprachig / auf Deutsch*.

### Keyword clusters → target page

| Cluster | Example keywords | Target page |
|---|---|---|
| Zanzibar excursions (core) | Sansibar Ausflüge, Sansibar Ausflüge buchen, private Ausflüge Sansibar, Sansibar private Touren | `/ausfluege` |
| Stone Town | Stone Town Führung, Stone Town Führung deutsch, Stone Town Sehenswürdigkeiten | Tour „Stone Town Führung“, destination `/reiseziele/stone-town`, blog article |
| Boat trips | Sansibar Bootstour, Dhau Sonnenuntergang Sansibar, Prison Island Sansibar / Gefängnisinsel, Mnemba Schnorcheln | category „Bootsausflüge Sansibar“ + tour pages |
| Nature & culture | Jozani Forest, Rote Stummelaffen Sansibar, Gewürztour Sansibar, Sansibar Kulturreise | tour pages, categories |
| Safari (core) | Tansania Safari buchen, Private Safari Tansania, Privatsafari Tansania | `/safaris` |
| Parks | Serengeti Safari, Ngorongoro Safari, Ngorongoro Krater, Tarangire Safari | safari tour pages, destinations |
| Safari from Zanzibar | Safari ab Sansibar, Tagessafari ab Sansibar, Mikumi / Nyerere Safari ab Sansibar | safari tour pages |
| Price intent | Tansania Safari Kosten, Safari Preise Tansania, Safari Tansania Preis pro Person | safari pages (price table) + **new blog article „Was kostet eine Safari in Tansania?“** |
| Round trips | Tansania Rundreise, Tansania Sansibar Rundreise, Safari und Badeurlaub | blog + future combination tours |
| Spiritual / cultural | Spirituelle Reisen Tansania, religiöse und kulturelle Reisen Tansania, Moscheen Stone Town, Bagamoyo Mission, Kilwa Ruinen | `/spirituelle-reisen`, its tours, blog article |
| Travel planning | Beste Reisezeit Sansibar / Tansania, Visum Tansania, Sansibar Kleidung Frauen, Sansibar Geld | blog + FAQ page |

The visible German name is „Spirituelle Reisen“ (no mixed languages on the page). German searchers who type the English phrase „Spiritual Tours Sansibar“ can be reached with a German blog article that mentions the term naturally once.

### Content plan (next articles)

1. Was kostet eine Safari in Tansania? (with link to the safari price tables)
2. Safari ab Sansibar: Tagessafari oder mehrere Tage?
3. Sansibar Ausflüge: die 10 schönsten Erlebnisse
4. Sansibar-Knigge: Kleidung, Ramadan, Fotografieren
5. Kilimandscharo besteigen: Routen und Vorbereitung
6. Tansania & Sansibar kombinieren: Beispielrouten

Write naturally, one main topic per page, link to the matching tours. Avoid keyword stuffing, duplicate texts across tours and bought backlinks.

## Google Search Console – after go-live

1. Open <https://search.google.com/search-console> → *Add property*.
2. **Domain property** (recommended): add the TXT record Google shows in hPanel → Domains → DNS, wait, click *Verify*.
   **Or URL-prefix property**: choose *HTML tag*, copy only the `content="…"` value into Admin → Settings → SEO → *Google Search Console verification code*, save, click *Verify*.
3. *Sitemaps* → submit `sitemap.xml`.
4. *URL inspection* → test the homepage and a tour → *Request indexing*.
5. Check *Pages* (coverage) and *Enhancements* after a few days; validate tour pages in the [Rich Results Test](https://search.google.com/test/rich-results).

Indexing and rankings take days to weeks; nothing can be guaranteed until Search Console reports it.

## Google Analytics

Not installed, on purpose: it sets cookies and would need a consent banner, which conflicts with the cookie-free privacy requirement. The built-in analytics covers traffic, sources, devices, languages, countries and tour conversion without cookies. If Google Analytics is required later, it must be added together with a consent banner.
