<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Base content. Safe to run once on a fresh database (skips tables that already have rows).
 *
 * IMPORTANT
 *  - No company facts, prices, reviews or testimonials are invented.
 *  - All tours are created as UNVERIFIED DRAFTS: they stay hidden from the public site until an
 *    administrator completes the verification checklist and publishes them.
 *  - Safari prices must be entered from Safaris.pdf (Admin → Tours → Pricing).
 *  - Legal pages contain clearly marked [PLATZHALTER] that must be completed (ideally checked by a lawyer).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $seed = fn (string $table) => DB::table($table)->count() === 0;
        $insert = fn (string $table, array $row) => DB::table($table)->insertGetId($row + ['created_at' => now(), 'updated_at' => now()]);

        // ---------------- Categories ----------------
        if ($seed('categories')) {
            $cats = [
                ['Private Touren Sansibar', 'zanzibar', 'Individuelle Ausflüge nur für Sie und Ihre Mitreisenden – Zeitplan und Tempo bestimmen Sie.'],
                ['Strand-Erlebnisse Sansibar', 'zanzibar', 'Sandbänke, Lagunen und Korallenriffe: entspannte Tage am und im Indischen Ozean.'],
                ['Kulturtouren Sansibar', 'zanzibar', 'Swahili-Kultur, Gewürzfarmen, Märkte und Begegnungen mit Menschen vor Ort.'],
                ['Historische Touren Sansibar', 'zanzibar', 'Die Geschichte der Insel zwischen Handel, Sultanat und kolonialer Vergangenheit.'],
                ['Natur & Tierwelt Sansibar', 'zanzibar', 'Wälder, Mangroven und die Tierwelt der Insel – vom Rotstummelaffen bis zu Meeresschildkröten.'],
                ['Bootsausflüge Sansibar', 'zanzibar', 'Mit der Dhau aufs Meer: Schnorcheln, Sandbänke und Sonnenuntergänge.'],
                ['Wildlife-Safaris Tansania', 'tanzania', 'Pirschfahrten in den Nationalparks Tansanias – Serengeti, Ngorongoro, Tarangire und mehr.'],
                ['Private Safaris Tansania', 'tanzania', 'Private Safaris mit eigenem Fahrzeug und Fahrer-Guide, flexibel geplant.'],
                ['Kulturerlebnisse Tansania', 'tanzania', 'Begegnungen mit Kulturen und Traditionen auf dem tansanischen Festland.'],
                ['Bergtrekking', 'tanzania', 'Trekkingtouren am Kilimandscharo und in den Bergregionen Tansanias.'],
                ['Spirituelle Reisen', 'both', 'Entdecken Sie das religiöse und spirituelle Erbe Sansibars und Tansanias: historische Moscheen, Kirchen, Tempel und Pilgerorte – respektvoll begleitet von ortskundigen Guides und mit Rücksicht auf aktive Gotteshäuser.'],
            ];
            foreach ($cats as $i => [$name, $region, $desc]) {
                $insert('categories', ['name' => $name, 'slug' => slugify($name), 'region' => $region, 'description' => $desc, 'sort_order' => $i, 'is_visible' => 1, 'image' => 'assets/img/scenes/'.['beach', 'beach', 'spice', 'stone-town', 'ngorongoro', 'dhow', 'savanna', 'savanna', 'ngorongoro', 'kilimanjaro', 'spiritual'][$i].'.jpg']);
            }
            $this->command?->info('Categories seeded.');
        }

        // ---------------- Destinations ----------------
        if ($seed('destinations')) {
            $dest = [
                ['Stone Town', 'zanzibar', 'stone-town', 'Die historische Altstadt von Sansibar – UNESCO-Welterbe mit verwinkelten Gassen, geschnitzten Türen und Swahili-Architektur.', '<p>Stone Town, die Altstadt von Sansibar-Stadt, gehört seit dem Jahr 2000 zum UNESCO-Welterbe. In ihren engen Gassen treffen afrikanische, arabische, indische und europäische Einflüsse aufeinander – sichtbar an den kunstvoll geschnitzten Holztüren, den Balkonen und den Märkten.</p><p>Bei einer Führung entdecken Sie unter anderem den Darajani-Markt, die Forodhani-Gärten an der Uferpromenade und Orte, die an die Geschichte des Sklavenhandels erinnern.</p>'],
                ['Nungwi & Kendwa', 'zanzibar', 'beach', 'Der Norden Sansibars: Strände, an denen man unabhängig von den Gezeiten baden kann, und traditioneller Dhau-Bau.', '<p>Im Norden der Insel liegen die Orte Nungwi und Kendwa. Die Strände sind hier weniger stark von den Gezeiten geprägt als an der Ostküste. In Nungwi werden bis heute traditionelle Dhaus von Hand gebaut.</p>'],
                ['Paje & Ostküste', 'zanzibar', 'beach', 'Weite Lagunen, starke Gezeiten und ein Paradies für Kitesurfer.', '<p>An der Ostküste rund um Paje und Jambiani zieht sich das Meer bei Ebbe weit zurück und gibt Lagunen und Seegrasfelder frei. Die Region ist bei Kitesurfern beliebt.</p>'],
                ['Jozani-Wald', 'zanzibar', 'jozani', 'Sansibars einziger Nationalpark – Heimat der seltenen Sansibar-Rotstummelaffen.', '<p>Der Jozani-Chwaka-Bay-Nationalpark schützt Wald- und Mangrovengebiete im Zentrum der Insel. Bekannt ist er für den endemischen Sansibar-Rotstummelaffen.</p>'],
                ['Mnemba-Atoll', 'zanzibar', 'dhow', 'Korallenriff vor der Nordostküste – beliebt zum Schnorcheln.', '<p>Das Riff rund um das Mnemba-Atoll vor der Nordostküste Sansibars ist ein beliebtes Ziel zum Schnorcheln und Tauchen. Die Insel selbst ist in Privatbesitz und nicht öffentlich zugänglich.</p>'],
                ['Menai Bay', 'zanzibar', 'dhow', 'Schutzgebiet im Südwesten mit Sandbänken und Mangroven.', '<p>Das Menai Bay Conservation Area im Südwesten Sansibars umfasst kleine Inseln, Sandbänke und Mangrovenkanäle.</p>'],
                ['Serengeti', 'tanzania', 'safari-balloon', 'Endlose Savanne und Schauplatz der großen Tierwanderung.', '<p>Der Serengeti-Nationalpark im Norden Tansanias ist einer der bekanntesten Nationalparks Afrikas und UNESCO-Welterbe. Die Savanne ist Schauplatz der großen Wanderung von Gnus und Zebras, deren Route sich im Jahresverlauf verändert.</p>'],
                ['Ngorongoro-Krater', 'tanzania', 'ngorongoro', 'Ein eingestürzter Vulkan mit einer einzigartigen Tierwelt auf dem Kraterboden.', '<p>Der Ngorongoro-Krater ist Teil des Ngorongoro Conservation Area (UNESCO-Welterbe). Auf dem Kraterboden lebt eine große Vielfalt an Wildtieren.</p>'],
                ['Tarangire', 'tanzania', 'tarangire', 'Bekannt für große Elefantenherden und mächtige Affenbrotbäume.', '<p>Der Tarangire-Nationalpark ist für seine Elefanten und die markanten Baobab-Bäume bekannt, besonders in der Trockenzeit.</p>'],
                ['Lake Manyara', 'tanzania', 'ngorongoro', 'Grundwasserwald, Steilwand des Grabenbruchs und ein Natronsee.', '<p>Der Lake-Manyara-Nationalpark liegt am Fuß des Ostafrikanischen Grabenbruchs.</p>'],
                ['Kilimandscharo', 'tanzania', 'kilimanjaro', 'Afrikas höchster Berg (5.895 m) – Trekking auf verschiedenen Routen.', '<p>Der Kilimandscharo ist mit 5.895 Metern der höchste Berg Afrikas. Mehrere Routen führen zum Gipfel Uhuru Peak; eine gute Akklimatisierung ist entscheidend.</p>'],
                ['Bagamoyo', 'tanzania', 'stone-town', 'Historische Küstenstadt mit bewegter Vergangenheit und frühen Missionsstationen.', '<p>Bagamoyo an der Küste nördlich von Daressalam war ein bedeutender Handelsort. Hier befinden sich historische Bauten aus verschiedenen Epochen sowie eine der frühesten katholischen Missionsstationen Ostafrikas.</p>'],
                ['Kilwa', 'tanzania', 'spiritual', 'Ruinen von Kilwa Kisiwani – UNESCO-Welterbe der Swahili-Küste.', '<p>Die Ruinen von Kilwa Kisiwani und Songo Mnara gehören zum UNESCO-Welterbe. Zu den bekanntesten Bauwerken zählt die Große Moschee von Kilwa.</p>'],
            ];
            foreach ($dest as $i => [$name, $region, $img, $summary, $desc]) {
                $insert('destinations', ['name' => $name, 'slug' => slugify($name), 'region' => $region, 'summary' => $summary, 'description' => $desc, 'image' => 'assets/img/scenes/'.$img.'.jpg', 'is_published' => 1, 'sort_order' => $i]);
            }
            $this->command?->info('Destinations seeded.');
        }

        // ---------------- Tours (unverified drafts) ----------------
        if ($seed('tours')) {
            $cat = fn (string $name) => (int) DB::table('categories')->where('slug', slugify($name))->value('id');
            $dst = fn (string $name) => (int) DB::table('destinations')->where('slug', slugify($name))->value('id');
            $verifyNote = 'SEED DRAFT – verify every detail (content, duration, inclusions, photos) with the company before publishing.';
            $tours = [
                ['Stone Town Führung', 'Historische Touren Sansibar', 'Stone Town', 'zanzibar', 'excursion', 'Ca. 3 Stunden (Halbtag)', 'stone-town',
                    'Private Stadtführung durch das UNESCO-Welterbe Stone Town: Gassen, Märkte, geschnitzte Türen und die bewegte Geschichte der Insel.',
                    "UNESCO-Welterbe Stone Town zu Fuß entdecken\nDarajani-Markt und Gewürzhändler\nForodhani-Gärten an der Uferpromenade\nGedenkstätte zum ehemaligen Sklavenmarkt\nGeschnitzte Sansibar-Türen",
                    "Private Führung mit Guide\nAbholung im Hotel in Stone Town (nach Absprache)", "Eintrittsgelder (falls nicht anders vereinbart)\nTrinkgelder\nGetränke und Speisen"],
                ['Gewürztour auf einer Gewürzfarm', 'Kulturtouren Sansibar', 'Stone Town', 'zanzibar', 'excursion', 'Ca. 3–4 Stunden (Halbtag)', 'spice',
                    'Riechen, schmecken, staunen: Besuch einer Gewürzfarm, auf der Nelken, Zimt, Vanille und Muskat wachsen – Sansibars Ruf als „Gewürzinsel“ zum Anfassen.',
                    "Nelken, Zimt, Vanille und Muskat direkt an der Pflanze\nTropische Früchte probieren\nEinblick in den Gewürzanbau",
                    "Private Tour mit Guide\nTransfer ab/bis Hotel (nach Absprache)", "Trinkgelder\nPersönliche Ausgaben"],
                ['Prison Island & Riesenschildkröten', 'Bootsausflüge Sansibar', 'Stone Town', 'zanzibar', 'excursion', 'Ca. 3 Stunden (Halbtag)', 'dhow',
                    'Bootsfahrt zur Insel Changuu (Prison Island) vor Stone Town mit ihren Riesenschildkröten und Gelegenheit zum Schnorcheln.',
                    "Bootsfahrt ab Stone Town\nAldabra-Riesenschildkröten\nSchnorcheln (wetterabhängig)",
                    "Bootsfahrt\nGuide", "Eintritt auf der Insel (falls nicht anders vereinbart)\nTrinkgelder"],
                ['Jozani-Wald & Rotstummelaffen', 'Natur & Tierwelt Sansibar', 'Jozani-Wald', 'zanzibar', 'excursion', 'Ca. 3–4 Stunden (Halbtag)', 'jozani',
                    'Spaziergang im Jozani-Chwaka-Bay-Nationalpark: endemische Sansibar-Rotstummelaffen, Waldpfade und ein Mangroven-Steg.',
                    "Sansibar-Rotstummelaffen beobachten\nNaturpfad durch den Wald\nMangroven-Boardwalk",
                    "Private Tour mit Guide\nTransfer (nach Absprache)", "Parkeintritt (falls nicht anders vereinbart)\nTrinkgelder"],
                ['Dhau-Fahrt zum Sonnenuntergang', 'Bootsausflüge Sansibar', 'Stone Town', 'zanzibar', 'excursion', 'Ca. 2 Stunden', 'hero-zanzibar',
                    'Mit einer traditionellen Dhau in den Sonnenuntergang segeln – ein ruhiger, stimmungsvoller Abschluss des Tages.',
                    "Traditionelle Dhau\nSonnenuntergang über dem Indischen Ozean",
                    'Bootsfahrt', 'Trinkgelder'],
                ['Sandbank & Schnorcheln am Mnemba-Atoll', 'Strand-Erlebnisse Sansibar', 'Mnemba-Atoll', 'zanzibar', 'excursion', 'Ganztags oder halbtags', 'beach',
                    'Bootsausflug zum Riff am Mnemba-Atoll: Schnorcheln im klaren Wasser – je nach Saison mit der Chance auf Delfine.',
                    "Schnorcheln am Korallenriff\nBootsfahrt entlang der Nordostküste",
                    "Bootsfahrt\nSchnorchelausrüstung (nach Absprache)", "Meeresschutzgebühr (falls nicht anders vereinbart)\nTrinkgelder"],
                ['Safari ab Sansibar: Mikumi-Nationalpark', 'Wildlife-Safaris Tansania', null, 'tanzania', 'safari', 'Details laut Programm', 'savanna',
                    'Safari auf dem Festland, kombinierbar mit Ihrem Sansibar-Urlaub. Programm, Dauer und Preise werden aus der aktuellen Safari-Preisliste übernommen.',
                    "Pirschfahrten im Nationalpark\nPrivates Safarifahrzeug mit Fahrer-Guide", 'Laut Preisliste', 'Laut Preisliste'],
                ['Serengeti & Ngorongoro Safari', 'Private Safaris Tansania', 'Serengeti', 'tanzania', 'safari', 'Mehrere Tage (laut Programm)', 'ngorongoro',
                    'Private Safari zu zwei der bekanntesten Schutzgebiete Afrikas: die Weiten der Serengeti und der Ngorongoro-Krater.',
                    "Pirschfahrten in der Serengeti\nTag im Ngorongoro-Krater\nPrivates Safarifahrzeug mit Fahrer-Guide", 'Laut Preisliste', 'Laut Preisliste'],
                ['Tarangire & Lake Manyara Safari', 'Wildlife-Safaris Tansania', 'Tarangire', 'tanzania', 'safari', 'Mehrere Tage (laut Programm)', 'tarangire',
                    'Elefantenherden und Baobabs im Tarangire, dazu der Lake-Manyara-Nationalpark am Grabenbruch.',
                    "Elefanten im Tarangire-Nationalpark\nLake Manyara am Grabenbruch", 'Laut Preisliste', 'Laut Preisliste'],
                ['Kilimandscharo-Besteigung', 'Bergtrekking', 'Kilimandscharo', 'tanzania', 'safari', 'Mehrere Tage (je nach Route)', 'kilimanjaro',
                    'Trekking zum Uhuru Peak, dem höchsten Punkt Afrikas. Route, Dauer und Leistungen werden individuell abgestimmt.',
                    "Gipfelziel Uhuru Peak (5.895 m)\nRoute nach Wahl und Kondition", 'Laut Angebot', 'Laut Angebot'],
                ['Islamisches Erbe von Stone Town', 'Spirituelle Reisen', 'Stone Town', 'zanzibar', 'excursion', 'Ca. 3 Stunden (Halbtag)', 'spiritual',
                    'Ein respektvoller Rundgang zu historischen Moscheen und Orten islamischer Gelehrsamkeit in Stone Town – mit Einblicken in die Rolle des Islam in der Swahili-Kultur.',
                    "Historische Moscheen von außen und – wo Besucher willkommen sind – von innen\nKoranschulen (Madrasa) und Swahili-Gelehrsamkeit\nBesuch außerhalb der Gebetszeiten",
                    'Private Führung mit ortskundigem Guide', "Spenden (freiwillig)\nTrinkgelder"],
                ['Stone Town der Religionen: Moscheen, Kathedrale & Tempel', 'Spirituelle Reisen', 'Stone Town', 'zanzibar', 'excursion', 'Ca. 3 Stunden (Halbtag)', 'stone-town',
                    'Stone Town ist seit Jahrhunderten ein Ort, an dem verschiedene Glaubensgemeinschaften zusammenleben. Diese Führung verbindet Moscheen, die anglikanische Christ Church Cathedral am Ort des ehemaligen Sklavenmarkts und hinduistische Tempel.',
                    "Christ Church Cathedral und Gedenkstätte am ehemaligen Sklavenmarkt\nHistorische Moscheen der Altstadt\nHinduistische Tempel der indischen Gemeinschaft",
                    'Private Führung mit Guide', "Eintritt Kathedrale/Gedenkstätte (falls nicht anders vereinbart)\nTrinkgelder"],
                ['Bagamoyo: Missionsgeschichte & Kaole-Ruinen', 'Spirituelle Reisen', 'Bagamoyo', 'tanzania', 'excursion', 'Tagesausflug ab Daressalam', 'stone-town',
                    'Tagesausflug nach Bagamoyo: das Gelände der frühen katholischen Mission mit Museum sowie die Ruinen von Kaole mit Moschee- und Grabanlagen aus der Swahili-Zeit.',
                    "Katholische Mission Bagamoyo mit Museum\nRuinen von Kaole\nHistorische Altstadt",
                    'Private Tour mit Guide', "Eintrittsgelder (falls nicht anders vereinbart)\nTrinkgelder"],
                ['Kilwa Kisiwani: Ruinen der Swahili-Küste', 'Spirituelle Reisen', 'Kilwa', 'tanzania', 'excursion', 'Mehrtägig (laut Programm)', 'spiritual',
                    'Reise zum UNESCO-Welterbe Kilwa Kisiwani mit der Großen Moschee und weiteren Zeugnissen der mittelalterlichen Swahili-Kultur.',
                    "Große Moschee von Kilwa\nRuinen des Husuni Kubwa\nBootsüberfahrt nach Kilwa Kisiwani", 'Laut Angebot', 'Laut Angebot'],
            ];
            foreach ($tours as $i => [$title, $catName, $destName, $region, $type, $duration, $img, $summary, $highlights, $incl, $excl]) {
                $isSafari = $type === 'safari';
                $id = $insert('tours', [
                    'category_id' => $cat($catName) ?: null,
                    'destination_id' => $destName ? ($dst($destName) ?: null) : null,
                    'title' => $title, 'slug' => slugify($title), 'region' => $region, 'tour_type' => $type,
                    'summary' => $summary,
                    'description' => '<p>'.e($summary).'</p><p>Alle Details – Ablauf, Treffpunkt und Leistungen – stimmen wir vor der Buchung persönlich mit Ihnen ab.</p>',
                    'highlights' => $highlights, 'duration' => $duration,
                    'departure_info' => $isSafari ? 'Abfahrt und Treffpunkt laut Programm bzw. nach Absprache.' : 'Abholung im Hotel nach Absprache.',
                    'included' => $incl, 'excluded' => $excl,
                    'practical_info' => '<ul><li>Leichte, bequeme Kleidung; Schultern und Knie bedeckt beim Besuch religiöser Stätten und in der Altstadt.</li><li>Sonnenschutz, Kopfbedeckung und Wasser mitnehmen.</li></ul>',
                    'pricing_mode' => $isSafari ? 'group_tiers' : 'on_request',
                    'tier_price_type' => 'per_person',
                    'min_participants' => 1, 'max_participants' => $isSafari ? 7 : 15,
                    'status' => 'draft', 'checklist' => json_encode([]),
                    'is_featured' => $i < 6 || $isSafari ? 1 : 0, 'featured_order' => $i,
                    'image' => 'assets/img/scenes/'.$img.'.jpg',
                    'admin_notes' => $verifyNote.($isSafari ? "\nPRICES: enter the group-size prices from Safaris.pdf (Pricing tab)." : ''),
                    'sort_order' => $i,
                ]);
                if ($isSafari) {
                    $insert('tour_faqs', ['tour_id' => $id, 'question' => 'Wie setzt sich der Preis zusammen?', 'answer' => 'Der Preis pro Person hängt von der Gruppengröße ab. Die aktuelle Staffelung sehen Sie im Abschnitt „Preise“; der genaue Gesamtpreis wird mit unserer Bestätigung mitgeteilt.', 'sort_order' => 0]);
                }
            }
            $this->command?->info(count($tours).' draft tours seeded (hidden until verified & published).');
        }

        // ---------------- Homepage sections ----------------
        if ($seed('home_sections')) {
            $sections = [
                ['hero', 'Hero', 'Willkommen auf Sansibar', "Sansibar erleben\nTansania entdecken", 'Private Ausflüge auf der Gewürzinsel und Safaris in Tansanias Nationalparks – individuell geplant und persönlich betreut.', null, 'Touren entdecken', 'touren', ['secondary_label' => 'Angebot anfordern', 'show_badge' => true]],
                ['search', 'Search bar', 'Ihre Reise, Ihr Tempo', 'Finden Sie Ihr Erlebnis', null, null, null, null, []],
                ['about', 'About', 'Über uns', 'Reisen mit Herz und Ortskenntnis', null, '<p>Abbas Private Guide Zanzibar plant und begleitet private Ausflüge auf Sansibar sowie Safaris in Tansania – persönlich, auf Deutsch und ohne Massenabfertigung.</p><p>Bei uns reisen Sie nur mit Ihrer Gruppe: Wir stimmen Route, Tempo und Reisezeit auf Ihre Wünsche ab, zeigen Ihnen bekannte Highlights ebenso wie ruhige Orte abseits der Touristenströme und erklären Kultur, Geschichte und Natur der Region. Auch spirituelle Reisen zu Moscheen, Kirchen und historischen Stätten gehören zu unserem Angebot.</p><p>Jede Anfrage ist kostenlos und unverbindlich – verbindlich wird eine Buchung erst, wenn wir sie persönlich bestätigen.</p>', 'Mehr über uns', 'ueber-uns', ['checks' => ['Private Touren', 'Individuelle Planung', 'Persönliche Bestätigung']]],
                ['destinations', 'Popular destinations', 'Reiseziele', 'Beliebte Reiseziele', null, null, 'Alle Reiseziele', 'reiseziele', []],
                ['featured_zanzibar', 'Featured Zanzibar tours', 'Private Ausflüge', 'Ausflüge auf Sansibar', 'Unsere beliebtesten Erlebnisse auf der Gewürzinsel – privat geführt.', null, 'Alle Ausflüge', 'ausfluege', []],
                ['featured_safaris', 'Featured Tanzania safaris', 'Safaris in Tansania', 'Auf Safari in Tansania', 'Serengeti, Ngorongoro und mehr – Preise richten sich nach der Gruppengröße.', null, 'Alle Safaris', 'safaris', []],
                ['why_us', 'Why choose us', 'Warum mit uns reisen', 'Ihr Erlebnis, persönlich geplant', 'Wir verbinden die Schönheit Sansibars und Tansanias mit einer Planung, die zu Ihnen passt.', null, null, null, ['items' => [
                    ['icon' => 'compass', 'title' => 'Privat & flexibel', 'text' => 'Sie sind nur mit Ihrer eigenen Gruppe unterwegs – Startzeit und Tempo stimmen wir gemeinsam ab.'],
                    ['icon' => 'shield', 'title' => 'Persönlich bestätigt', 'text' => 'Jede Anfrage prüfen wir individuell und bestätigen sie persönlich – mit PDF-Bestätigung.'],
                    ['icon' => 'heart', 'title' => 'Mit Respekt reisen', 'text' => 'Wir zeigen Ihnen Land und Leute mit Respekt vor Kultur, Glauben und Natur.'],
                    ['icon' => 'message', 'title' => 'Direkter Kontakt', 'text' => 'Fragen per E-Mail, Telefon oder WhatsApp – Sie erreichen uns direkt.'],
                ]]],
                ['how_it_works', 'How it works', 'So einfach geht’s', 'In vier Schritten zu Ihrem Erlebnis', null, null, null, null, ['steps' => [
                    ['title' => 'Erlebnis wählen', 'text' => 'Stöbern Sie in unseren Ausflügen und Safaris oder schildern Sie uns Ihren Wunsch.'],
                    ['title' => 'Unverbindlich anfragen', 'text' => 'Wählen Sie Datum, Teilnehmer und Optionen – Sie sehen sofort den geschätzten Preis.'],
                    ['title' => 'Persönliche Bestätigung', 'text' => 'Wir prüfen die Verfügbarkeit und senden Ihnen die verbindliche Bestätigung als PDF.'],
                    ['title' => 'Erlebnis genießen', 'text' => 'Wir holen Sie ab – Sie genießen Sansibar und Tansania ganz entspannt.'],
                ]]],
                ['reviews', 'Customer reviews', 'Bewertungen', 'Das sagen unsere Gäste', null, null, null, null, []],
                ['blog', 'Blog', 'Unser Blog', "Reisegeschichten\n& Reisetipps", 'Reiseführer, Safari-Wissen und Kultur – für eine gut vorbereitete Reise.', null, 'Alle Artikel', 'blog', []],
            ];
            foreach ($sections as $i => [$key, $label, $eyebrow, $title, $subtitle, $body, $btn, $btnUrl, $data]) {
                $insert('home_sections', ['section_key' => $key, 'label' => $label, 'eyebrow' => $eyebrow, 'title' => $title, 'subtitle' => $subtitle, 'body' => $body, 'button_label' => $btn, 'button_url' => $btnUrl, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'is_visible' => 1, 'sort_order' => $i]);
            }
            $this->command?->info('Homepage sections seeded.');
        }

        // ---------------- Pages ----------------
        if ($seed('pages')) {
            $ph = fn (string $t) => '<span class="placeholder">[PLATZHALTER: '.$t.']</span>';
            $pages = [
                ['Startseite', 'startseite', 'default', null, '<p>SEO-Einstellungen der Startseite. Die Inhalte bearbeiten Sie unter „Homepage“.</p>', 1],
                ['Über uns', 'ueber-uns', 'about', 'Lernen Sie das Team hinter Ihren Reisen kennen.',
                    '<h2>Wer wir sind</h2><p>Abbas Private Guide Zanzibar plant und begleitet private Ausflüge auf Sansibar und Safaris in Tansania. Wir sind ein persönlicher, deutschsprachiger Reiseservice: Sie sprechen direkt mit uns, nicht mit einem Callcenter – von der ersten Anfrage bis zum letzten Tag Ihrer Reise.</p><h2>Was wir anbieten</h2><p>Private Ausflüge auf Sansibar – von der Stone-Town-Führung über Gewürzfarm und Strände bis zur Dhau-Fahrt –, Safaris in Tansania sowie kulturelle und spirituelle Reisen zu Moscheen, Kirchen und historischen Stätten. Alles wird nach Ihren Wünschen geplant, nicht nach einem Standardprogramm.</p><h2>So arbeiten wir</h2><ul><li><strong>Privat geführt:</strong> Sie sind nur mit Ihrer eigenen Gruppe unterwegs – ohne fremde Mitreisende.</li><li><strong>Individuell geplant:</strong> Route, Tempo und Reisezeit stimmen wir mit Ihnen ab.</li><li><strong>Transparent:</strong> Jede Anfrage ist kostenlos und unverbindlich. Den genauen Preis nennen wir Ihnen vor der Buchung, verbindlich wird sie erst mit unserer persönlichen Bestätigung.</li><li><strong>Mit Respekt:</strong> Wir erklären Kultur, Geschichte und Natur der Region und bitten unsere Gäste, Menschen, Glaubensstätten und Tiere respektvoll zu behandeln.</li></ul><h2>Ihre Reise anfragen</h2><p>Erzählen Sie uns, was Sie sich wünschen – wir melden uns persönlich bei Ihnen. Nutzen Sie dafür einfach die Buchungsanfrage oder die Kontaktseite.</p>', 1],
                ['Impressum', 'impressum', 'legal', null,
                    '<h2>Angaben gemäß § 5 DDG</h2><p>'.$ph('Firmenname und Rechtsform').'<br>'.$ph('Straße, Hausnummer').'<br>'.$ph('PLZ, Ort, Land').'</p><h2>Vertreten durch</h2><p>'.$ph('Name der vertretungsberechtigten Person(en)').'</p><h2>Kontakt</h2><p>Telefon: '.$ph('Telefonnummer').'<br>E-Mail: '.$ph('E-Mail-Adresse').'</p><h2>Registereintrag / Lizenz</h2><p>'.$ph('Handelsregister/Registernummer bzw. Tourismus-Lizenz (z. B. TALA / Zanzibar Commission for Tourism)').'</p><h2>Umsatzsteuer-ID</h2><p>'.$ph('falls vorhanden').'</p><h2>Verantwortlich für den Inhalt</h2><p>'.$ph('Name und Anschrift').'</p><p><em>Hinweis: Bitte lassen Sie das Impressum rechtlich prüfen.</em></p>', 1],
                ['Datenschutzerklärung', 'datenschutz', 'legal', null,
                    '<h2>1. Verantwortlicher</h2><p>'.$ph('Name, Anschrift, E-Mail des Verantwortlichen').'</p>'
                    .'<h2>2. Hosting</h2><p>Diese Website wird bei '.$ph('Hosting-Anbieter, z. B. Hostinger International Ltd., Anschrift').' gehostet. Beim Aufruf der Website verarbeitet der Server technisch notwendige Daten (z. B. IP-Adresse in Server-Logfiles) zur Auslieferung und Absicherung der Website.</p>'
                    .'<h2>3. Reichweitenmessung ohne Cookies</h2><p>Wir verwenden eine eigene, datenschutzfreundliche Besucherstatistik. Es werden <strong>keine Cookies</strong> gesetzt und <strong>keine IP-Adressen gespeichert</strong>. Zur Zählung eindeutiger Besuche wird ein Hashwert aus IP-Adresse, Browserkennung und einem täglich wechselnden Zufallswert gebildet; der Zufallswert wird täglich verworfen, sodass Besucher nicht über Tage hinweg wiedererkannt werden können. Gespeichert werden aggregierbare Angaben wie aufgerufene Seite, Herkunftsseite, Gerätetyp, Browsersprache und ein aus der Zeitzone abgeleitetes, ungefähres Land. Browser mit aktivierter „Do Not Track“- bzw. „Global Privacy Control“-Einstellung werden nicht erfasst.</p>'
                    .'<h2>4. Technisch notwendiges Cookie</h2><p>Nur wenn Sie ein Formular nutzen (z. B. Buchungsanfrage, Kontakt, Angebot), wird ein Sitzungs-Cookie gesetzt, das dem Schutz vor Missbrauch (CSRF-Schutz) dient und mit dem Schließen des Browsers gelöscht wird (Art. 6 Abs. 1 lit. f DSGVO bzw. § 25 Abs. 2 TDDDG).</p>'
                    .'<h2>5. Buchungs-, Kontakt- und Angebotsanfragen</h2><p>Die von Ihnen angegebenen Daten (Name, E-Mail, Telefon, Land, Reisedaten, Nachricht) verarbeiten wir zur Bearbeitung Ihrer Anfrage und zur Durchführung der Reise (Art. 6 Abs. 1 lit. b DSGVO). Sie erhalten automatische E-Mails zum Eingang und zum Status Ihrer Anfrage. '.$ph('Speicherdauer / Löschfristen').'</p>'
                    .'<h2>6. Bewertungen</h2><p>Bewertungen werden erst nach Prüfung veröffentlicht. Veröffentlicht werden Name, Land, Bewertung und Text; die E-Mail-Adresse wird nicht veröffentlicht.</p>'
                    .'<h2>7. WhatsApp</h2><p>Wenn Sie uns über einen WhatsApp-Link kontaktieren, gelten die Datenschutzbestimmungen von WhatsApp (Meta). Die Nutzung ist freiwillig.</p>'
                    .'<h2>8. Google Maps</h2><p>Die Karte auf der Kontaktseite wird erst nach Ihrem Klick geladen. Dabei werden Daten an Google übertragen.</p>'
                    .'<h2>9. Ihre Rechte</h2><p>Sie haben das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Datenübertragbarkeit und Widerspruch sowie das Recht auf Beschwerde bei einer Aufsichtsbehörde.</p>'
                    .'<p><em>Hinweis: Diese Vorlage ersetzt keine Rechtsberatung. Bitte lassen Sie die Datenschutzerklärung prüfen.</em></p>', 1],
                ['Allgemeine Geschäftsbedingungen', 'agb', 'legal', null,
                    '<h2>1. Geltungsbereich</h2><p>'.$ph('Vertragspartner und Geltungsbereich').'</p><h2>2. Buchung und Vertragsschluss</h2><p>Eine über die Website gesendete Buchungsanfrage ist unverbindlich. Ein Vertrag kommt erst mit unserer schriftlichen Bestätigung per E-Mail (PDF-Buchungsbestätigung) zustande.</p><h2>3. Preise und Zahlung</h2><p>'.$ph('Zahlungsbedingungen: Anzahlung, Restzahlung, Zahlungswege, Währung').'</p><h2>4. Stornierung durch den Gast</h2><p>'.$ph('Stornierungsfristen und -gebühren').'</p><h2>5. Absage durch den Veranstalter</h2><p>'.$ph('z. B. bei Unwetter, Sicherheitsgründen, Mindestteilnehmerzahl').'</p><h2>6. Haftung</h2><p>'.$ph('Haftungsregelungen').'</p><h2>7. Versicherung</h2><p>'.$ph('Empfehlung Reise-/Krankenversicherung').'</p><h2>8. Schlussbestimmungen</h2><p>'.$ph('Anwendbares Recht, Gerichtsstand').'</p><p><em>Hinweis: Bitte lassen Sie die AGB rechtlich prüfen.</em></p>', 1],
            ];
            foreach ($pages as [$title, $slug, $tpl, $intro, $content, $system]) {
                $insert('pages', ['title' => $title, 'slug' => $slug, 'template' => $tpl, 'intro' => $intro, 'content' => $content, 'status' => 'published', 'is_system' => $system]);
            }
            $this->command?->info('Pages seeded (legal pages contain placeholders).');
        }

        // ---------------- Menus ----------------
        if ($seed('menu_items')) {
            $add = fn (string $loc, string $label, ?string $url, string $type = 'url', ?int $parent = null, int $sort = 0) => $insert('menu_items', ['location' => $loc, 'label' => $label, 'url' => $url, 'link_type' => $type, 'parent_id' => $parent, 'sort_order' => $sort, 'is_visible' => 1]);
            $add('header', 'Ausflüge', 'ausfluege', 'tours_dropdown', null, 1);
            $add('header', 'Safaris', 'safaris', 'url', null, 2);
            $add('header', 'Reiseziele', 'reiseziele', 'url', null, 3);
            $add('header', 'Spirituelle Reisen', 'spirituelle-reisen', 'url', null, 4);
            $add('header', 'Blog', 'blog', 'url', null, 5);
            $about = $add('header', 'Über uns', 'ueber-uns', 'url', null, 6);
            $add('header', 'Über uns', 'ueber-uns', 'url', $about, 0);
            $add('header', 'Bewertungen', 'bewertungen', 'url', $about, 1);
            $add('header', 'Häufig gestellte Fragen', 'haeufige-fragen', 'url', $about, 2);
            $add('header', 'Buchungsstatus', 'buchung/status', 'url', $about, 3);
            $add('header', 'Kontakt', 'kontakt', 'url', null, 7);
            $n = 0;
            foreach (['Ausflüge' => 'ausfluege', 'Safaris' => 'safaris', 'Spirituelle Reisen' => 'spirituelle-reisen', 'Reiseziele' => 'reiseziele', 'Über uns' => 'ueber-uns', 'Bewertungen' => 'bewertungen', 'Blog' => 'blog', 'Häufig gestellte Fragen' => 'haeufige-fragen', 'Buchungsstatus' => 'buchung/status', 'Kontakt' => 'kontakt'] as $label => $u) {
                $add('footer', $label, $u, 'url', null, $n++);
            }
            $n = 0;
            foreach (['Impressum' => 'impressum', 'Datenschutz' => 'datenschutz', 'AGB' => 'agb'] as $label => $u) {
                $add('footer_legal', $label, $u, 'url', null, $n++);
            }
            $this->command?->info('Menus seeded.');
        }

        // ---------------- General FAQs ----------------
        if ($seed('faqs')) {
            $faqs = [
                ['Buchung & Bezahlung', 'Ist meine Buchungsanfrage sofort verbindlich?', 'Nein. Ihre Anfrage ist zunächst unverbindlich. Wir prüfen die Verfügbarkeit und senden Ihnen anschließend eine verbindliche Buchungsbestätigung als PDF per E-Mail.'],
                ['Buchung & Bezahlung', 'Wie kann ich den Status meiner Buchung prüfen?', 'Nach Ihrer Anfrage erhalten Sie einen persönlichen Link per E-Mail. Alternativ geben Sie unter „Buchungsstatus“ Ihre Buchungsnummer und E-Mail-Adresse ein.'],
                ['Buchung & Bezahlung', 'Wie wird der Safari-Preis berechnet?', 'Safari-Preise richten sich nach der Gruppengröße: Je mehr Personen gemeinsam reisen, desto geringer ist in der Regel der Preis pro Person. Der geschätzte Gesamtpreis wird Ihnen im Buchungsformular sofort angezeigt.'],
                ['Buchung & Bezahlung', 'Wie und wann bezahle ich?', 'Die Zahlungsmodalitäten teilen wir Ihnen zusammen mit der Buchungsbestätigung mit. Details finden Sie in unseren AGB.'],
                ['Einreise & Gesundheit', 'Brauche ich ein Visum für Tansania und Sansibar?', 'Für die meisten Reisenden aus Deutschland, Österreich und der Schweiz ist ein Visum erforderlich. Bitte informieren Sie sich rechtzeitig über die aktuellen Einreisebestimmungen auf den offiziellen Seiten der tansanischen Einwanderungsbehörde sowie bei Ihrem Auswärtigen Amt.'],
                ['Einreise & Gesundheit', 'Welche Impfungen oder Gesundheitsvorsorge sind nötig?', 'Die Empfehlungen ändern sich und hängen von Ihrer Reiseroute ab. Lassen Sie sich bitte rechtzeitig von Ihrer Hausarztpraxis oder einer reisemedizinischen Beratungsstelle beraten – auch zur Malaria-Prophylaxe.'],
                ['Vor Ort', 'Welche Kleidung ist auf Sansibar angemessen?', 'Sansibar ist überwiegend muslimisch geprägt. In Stone Town, in Dörfern und beim Besuch religiöser Stätten sollten Schultern und Knie bedeckt sein. Badekleidung ist am Strand und im Hotel üblich.'],
                ['Vor Ort', 'Welche Währung wird verwendet?', 'Landeswährung ist der Tansania-Schilling (TZS). Im Tourismus werden häufig auch US-Dollar akzeptiert. Kartenzahlung ist nicht überall möglich.'],
                ['Vor Ort', 'Wann ist die beste Reisezeit?', 'Als besonders beliebt gelten die trockeneren Monate etwa von Juni bis Oktober sowie Januar und Februar. Die großen Regenzeiten liegen meist um April/Mai und – kürzer – um November. Safaris sind grundsätzlich ganzjährig möglich.'],
                ['Spirituelle Reisen', 'Kann ich als Besucher Moscheen betreten?', 'Viele Moscheen sind aktive Gebetsorte und nicht immer für Besucher geöffnet. Wir besuchen religiöse Stätten nur dort, wo Gäste willkommen sind, und außerhalb der Gebetszeiten. Ihr Guide informiert Sie vor Ort über die geltenden Regeln.'],
            ];
            foreach ($faqs as $i => [$group, $q, $a]) {
                $insert('faqs', ['group_name' => $group, 'question' => $q, 'answer' => $a, 'sort_order' => $i, 'is_visible' => 1]);
            }
            $this->command?->info('FAQs seeded.');
        }

        // ---------------- Blog ----------------
        if ($seed('blog_categories')) {
            foreach (['Reiseführer', 'Safari', 'Kultur & Geschichte', 'Reisetipps'] as $i => $c) {
                $insert('blog_categories', ['name' => $c, 'slug' => slugify($c), 'sort_order' => $i]);
            }
            $catId = fn (string $n) => (int) DB::table('blog_categories')->where('slug', slugify($n))->value('id');
            $posts = [
                ['Beste Reisezeit für Sansibar und Tansania', 'Reisetipps', 'savanna', '-6 days', true,
                    'Wann lohnt sich eine Reise nach Sansibar und auf Safari in Tansania? Ein Überblick über Trocken- und Regenzeiten.',
                    '<p>Sansibar und Tansania liegen nahe dem Äquator – die Temperaturen sind das ganze Jahr über warm. Für die Reiseplanung wichtiger als die Temperatur sind die <strong>Regenzeiten</strong>.</p><h2>Trockenzeiten</h2><p>Als besonders angenehme Reisezeit gelten die trockeneren Monate etwa von <strong>Juni bis Oktober</strong>. Auch <strong>Januar und Februar</strong> sind meist warm und vergleichsweise trocken. In dieser Zeit sind Strände und Safaris gleichermaßen beliebt.</p><h2>Regenzeiten</h2><p>Die sogenannte große Regenzeit fällt meist in die Monate um <strong>April und Mai</strong>, eine kürzere Regenzeit häufig um den <strong>November</strong>. Regen bedeutet nicht zwingend ganze Tage Regen – oft sind es kräftige Schauer. Dafür ist es ruhiger und die Landschaft grün.</p><h2>Safari und die große Tierwanderung</h2><p>Die Gnus und Zebras der Serengeti ziehen im Jahresverlauf in einem großen Kreis durch das Ökosystem. Wo sich die Herden aufhalten, hängt von den Regenfällen ab und schwankt von Jahr zu Jahr. Wir beraten Sie gern, welche Region zu Ihrem Reisedatum passt.</p><h2>Unser Tipp</h2><p>Kombinieren Sie einige Safari-Tage auf dem Festland mit entspannten Tagen auf Sansibar – so erleben Sie Tierwelt, Kultur und Strand in einer Reise.</p>'],
                ['Stone Town entdecken: Tipps für die Altstadt von Sansibar', 'Reiseführer', 'stone-town', '-12 days', false,
                    'Gassen, geschnitzte Türen, Märkte und Geschichte: So erleben Sie das UNESCO-Welterbe Stone Town.',
                    '<p>Stone Town, die Altstadt von Sansibar-Stadt, ist seit dem Jahr 2000 UNESCO-Welterbe. Das Labyrinth aus engen Gassen erzählt von Jahrhunderten des Handels über den Indischen Ozean.</p><h2>Die Türen von Sansibar</h2><p>Berühmt sind die kunstvoll geschnitzten Holztüren – manche mit indischen, andere mit arabischen Einflüssen. Achten Sie beim Spaziergang auf die Details.</p><h2>Märkte und Uferpromenade</h2><p>Der Darajani-Markt ist das lebendige Herz der Stadt. Am Abend lohnen sich die Forodhani-Gärten an der Uferpromenade.</p><h2>Geschichte bewusst erleben</h2><p>An der Stelle des ehemaligen Sklavenmarkts steht heute die anglikanische Christ Church Cathedral. Eine Gedenkstätte erinnert an die Opfer des Sklavenhandels – ein wichtiger Ort, um die Geschichte der Region zu verstehen.</p><h2>Respektvoll unterwegs</h2><p>Stone Town ist überwiegend muslimisch geprägt. Schultern und Knie sollten bedeckt sein; fragen Sie vor dem Fotografieren von Menschen um Erlaubnis.</p>'],
                ['Serengeti und Ngorongoro: Was Sie auf Safari erwartet', 'Safari', 'ngorongoro', '-20 days', false,
                    'Zwei der bekanntesten Schutzgebiete Afrikas – und wie eine Safari dort abläuft.',
                    '<p>Der <strong>Serengeti-Nationalpark</strong> und das <strong>Ngorongoro Conservation Area</strong> im Norden Tansanias gehören zum UNESCO-Welterbe und zu den bekanntesten Safarizielen der Welt.</p><h2>Die Serengeti</h2><p>Weite Grasebenen, Akazien und Felsformationen (Kopjes) prägen die Landschaft. Je nach Jahreszeit ziehen große Herden von Gnus und Zebras durch den Park.</p><h2>Der Ngorongoro-Krater</h2><p>Der Krater ist eine eingestürzte Vulkancaldera. Auf dem Kraterboden lebt eine außergewöhnlich dichte Tierwelt. Die Fahrt hinab in den Krater ist für viele Gäste ein Höhepunkt.</p><h2>Ablauf einer Safari</h2><p>Bei einer privaten Safari sind Sie mit Ihrem Fahrer-Guide im eigenen Fahrzeug unterwegs. Pirschfahrten finden häufig am frühen Morgen und am späten Nachmittag statt, wenn die Tiere besonders aktiv sind.</p><h2>Packliste in Kürze</h2><ul><li>Kleidung in gedeckten Farben, eine warme Jacke für die Morgenstunden</li><li>Sonnenschutz, Hut und Sonnenbrille</li><li>Fernglas und Ersatzakkus für die Kamera</li></ul>'],
                ['Spirituelle Reisen in Tansania: Glaube, Geschichte und Respekt', 'Kultur & Geschichte', 'spiritual', '-30 days', false,
                    'Von den Moscheen Stone Towns bis zu den Missionsorten von Bagamoyo: das religiöse Erbe Tansanias entdecken.',
                    '<p>Tansania und Sansibar sind von einer langen Geschichte religiöser Vielfalt geprägt. Islam, Christentum, Hinduismus und traditionelle Glaubensformen haben Spuren in Architektur, Kultur und Alltag hinterlassen.</p><h2>Sansibar: Islamisches Erbe der Swahili-Küste</h2><p>Der Islam prägt das Leben auf Sansibar seit vielen Jahrhunderten. In Stone Town finden sich zahlreiche historische Moscheen. Daneben erinnern die anglikanische Christ Church Cathedral und hinduistische Tempel an die verschiedenen Gemeinschaften der Stadt.</p><h2>Bagamoyo: frühe Missionsgeschichte</h2><p>In der Küstenstadt Bagamoyo entstand im 19. Jahrhundert eine der frühesten katholischen Missionsstationen Ostafrikas. In der Nähe liegen die Ruinen von Kaole mit Moscheen und Grabanlagen aus der Swahili-Zeit.</p><h2>Kilwa: Weltkulturerbe am Indischen Ozean</h2><p>Die Ruinen von Kilwa Kisiwani zählen zum UNESCO-Welterbe. Die Große Moschee gehört zu den bedeutendsten Bauwerken der mittelalterlichen Swahili-Küste.</p><h2>Respekt vor aktiven Gotteshäusern</h2><p>Viele Orte sind keine Museen, sondern lebendige Gebetsstätten. Wir besuchen sie nur dort, wo Gäste willkommen sind, außerhalb der Gebetszeiten und in angemessener Kleidung.</p>'],
            ];
            foreach ($posts as [$title, $c, $img, $when, $featured, $excerpt, $content]) {
                $insert('blog_posts', ['category_id' => $catId($c), 'author_name' => 'Redaktion', 'title' => $title, 'slug' => slugify($title), 'excerpt' => $excerpt, 'content' => $content, 'image' => 'assets/img/scenes/'.$img.'.jpg', 'image_alt' => $title, 'status' => 'published', 'published_at' => date('Y-m-d 09:00:00', strtotime($when)), 'is_featured' => $featured ? 1 : 0]);
            }
            foreach (['Sansibar', 'Safari', 'Reisezeit', 'Kultur'] as $t) {
                $insert('blog_tags', ['name' => $t, 'slug' => slugify($t)]);
            }
            $this->command?->info('Blog seeded (4 articles – please review before launch).');
        }

        Cache::flush();
        $this->command?->info('Done.');
    }
}
