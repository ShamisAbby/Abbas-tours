<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Adds spiritual tours for Zanzibar and mainland Tanzania (published; no prices – "on request"). */
    public function up(): void
    {
        $now = now();
        $catId = DB::table('categories')->where('slug', 'spirituelle-reisen')->value('id');

        if (! $catId) {
            return; // fresh install: the seeder creates the categories, these tours are added later via the admin
        }

        $dests = [
            ['Kizimkazi', 'zanzibar', 'spiritual', 'Fischerdorf an der Südküste Sansibars mit einer der ältesten Moscheen Ostafrikas.', '<p>Kizimkazi liegt an der Südwestküste Sansibars. Das Dorf ist für seine historische Moschee (Kizimkazi Dimbani) und die traditionelle Fischerei bekannt.</p>'],
            ['Daressalam', 'tanzania', 'stone-town', 'Tansanias größte Stadt – ein Nebeneinander von Kirchen, Moscheen und Tempeln.', '<p>In Daressalam leben Muslime, Christen und Hindus Tür an Tür. Historische Kirchen aus der deutschen Kolonialzeit stehen unweit des Hafens, Moscheen und Tempel prägen die Viertel der Innenstadt.</p>'],
        ];
        foreach ($dests as $i => [$name, $region, $img, $summary, $desc]) {
            $slug = slugify($name);
            if (! DB::table('destinations')->where('slug', $slug)->exists()) {
                DB::table('destinations')->insert(['name' => $name, 'slug' => $slug, 'region' => $region, 'summary' => $summary, 'description' => $desc, 'image' => 'assets/img/scenes/'.$img.'.jpg', 'is_published' => 1, 'sort_order' => 20 + $i, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $dst = fn (string $name) => DB::table('destinations')->where('slug', slugify($name))->value('id');

        $practical = '<ul><li>Bequeme, bedeckende Kleidung: Schultern und Knie bedeckt; Frauen führen ein Kopftuch mit (Moscheen).</li><li>Schuhe werden vor Moscheen und Tempeln ausgezogen – Schuhe zum leichten Ausziehen sind praktisch.</li><li>Aktive Gebetsstätten besuchen wir nur außerhalb der Gebetszeiten und nur dort, wo Gäste willkommen sind. Zugangsregeln können sich ändern.</li><li>Sonnenschutz, Kopfbedeckung und Wasser mitnehmen.</li></ul>';

        $tours = [
            [
                'title' => 'Kizimkazi-Moschee & Südküste Sansibars', 'dest' => 'Kizimkazi', 'region' => 'zanzibar', 'img' => 'spiritual',
                'duration' => 'Halbtag (nach Absprache)',
                'summary' => 'Besuch der historischen Moschee von Kizimkazi, einer der ältesten erhaltenen islamischen Stätten Ostafrikas, und Einblicke in das Leben im Fischerdorf an Sansibars Südküste.',
                'description' => '<p>Im Fischerdorf Kizimkazi an der Südküste Sansibars steht die Kizimkazi-Dimbani-Moschee. Sie gilt als eines der ältesten erhaltenen islamischen Bauwerke Ostafrikas; eine kufische Inschrift nennt das Jahr 1107.</p><p>Wir besuchen die Moschee mit einem ortskundigen Guide, erfahren mehr über die frühe Verbreitung des Islam an der Swahili-Küste und verbinden den Besuch mit einem Spaziergang durch das Dorf und an die Küste. Zeitpunkt und Ablauf stimmen wir persönlich mit Ihnen ab.</p>',
                'highlights' => "Historische Moschee von Kizimkazi mit kufischer Inschrift\nFrühe Geschichte des Islam an der Swahili-Küste\nDorfleben und Fischerei an der Südküste",
                'included' => 'Private Führung mit ortskundigem Guide',
                'excluded' => "Eintritt bzw. Spenden vor Ort (falls nicht anders vereinbart)\nTrinkgelder",
                'seo_title' => 'Kizimkazi-Moschee Sansibar – Spirituelle Tour',
                'seo_description' => 'Private Tour zur historischen Kizimkazi-Moschee an der Südküste Sansibars – respektvoll begleitet von einem ortskundigen deutschsprachigen Guide.',
            ],
            [
                'title' => 'Christ Church Cathedral & Gedenkstätte des Sklavenhandels', 'dest' => 'Stone Town', 'region' => 'zanzibar', 'img' => 'stone-town',
                'duration' => 'Ca. 2–3 Stunden',
                'summary' => 'Die anglikanische Kathedrale und die Gedenkstätte am Ort des ehemaligen Sklavenmarkts in Stone Town – ein bewegender Ort der Erinnerung und des Glaubens.',
                'description' => '<p>Die Christ Church Cathedral in Stone Town wurde nach dem Ende des Sklavenhandels in Sansibar auf dem Gelände des ehemaligen Sklavenmarkts errichtet. Heute erinnern die Kathedrale und die Gedenkstätte mit Skulpturen an das Leid der Menschen, die hier verkauft wurden.</p><p>Ihr Guide ordnet den Ort historisch ein und begleitet Sie ruhig und respektvoll. Im Anschluss kann der Rundgang auf Wunsch zu weiteren religiösen Stätten der Altstadt erweitert werden.</p>',
                'highlights' => "Christ Church Cathedral\nGedenkstätte am ehemaligen Sklavenmarkt\nGeschichte des Sklavenhandels und seiner Abschaffung",
                'included' => 'Private Führung mit ortskundigem Guide',
                'excluded' => "Eintritt zur Kathedrale/Gedenkstätte (falls nicht anders vereinbart)\nTrinkgelder",
                'seo_title' => 'Christ Church Cathedral Stone Town – Gedenkstätte Sklavenmarkt',
                'seo_description' => 'Private Führung zur Christ Church Cathedral und zur Gedenkstätte des ehemaligen Sklavenmarkts in Stone Town, Sansibar.',
            ],
            [
                'title' => 'Daressalam der Religionen: Kirchen, Moscheen & Tempel', 'dest' => 'Daressalam', 'region' => 'tanzania', 'img' => 'stone-town',
                'duration' => 'Halb- bis Ganztag',
                'summary' => 'Ein Rundgang durch Tansanias größte Stadt: historische Kirchen der Kolonialzeit, Moscheen und Tempel – und wie Glaubensgemeinschaften hier nebeneinander leben.',
                'description' => '<p>Daressalam ist ein Ort, an dem Christentum, Islam und Hinduismus dicht beieinander gelebt werden. Nahe dem Hafen stehen mit der Azania Front Lutheran Church und der St. Joseph\'s Cathedral zwei Kirchen aus der deutschen Kolonialzeit; in der Innenstadt prägen Moscheen und Tempel die Viertel.</p><p>Wir besuchen ausgewählte Stätten gemeinsam mit einem ortskundigen Guide – dort, wo Gäste willkommen sind, und außerhalb der Gebetszeiten. Route und Dauer stimmen wir vorab persönlich mit Ihnen ab.</p>',
                'highlights' => "Azania Front Lutheran Church und St. Joseph's Cathedral\nMoscheen und Tempel der Innenstadt\nBegegnungen mit dem religiösen Alltag der Stadt",
                'included' => 'Private Führung mit ortskundigem Guide',
                'excluded' => "Eintritt bzw. Spenden vor Ort (falls nicht anders vereinbart)\nTrinkgelder",
                'seo_title' => 'Daressalam Religionen-Tour – Kirchen, Moscheen, Tempel',
                'seo_description' => 'Private Tour zu historischen Kirchen, Moscheen und Tempeln in Daressalam, Tansania – respektvoll begleitet von einem ortskundigen Guide.',
            ],
        ];

        foreach ($tours as $i => $t) {
            $slug = slugify($t['title']);
            if (DB::table('tours')->where('slug', $slug)->exists()) {
                continue;
            }
            DB::table('tours')->insert([
                'category_id' => $catId, 'destination_id' => $dst($t['dest']) ?: null,
                'title' => $t['title'], 'slug' => $slug, 'region' => $t['region'], 'tour_type' => 'excursion',
                'summary' => $t['summary'], 'description' => $t['description'], 'highlights' => $t['highlights'], 'duration' => $t['duration'],
                'departure_info' => 'Abholung bzw. Treffpunkt nach Absprache.',
                'included' => $t['included'], 'excluded' => $t['excluded'], 'practical_info' => $practical,
                'pricing_mode' => 'on_request', 'tier_price_type' => 'per_person', 'min_participants' => 1, 'max_participants' => 15,
                'status' => 'published', 'verified_at' => $now, 'checklist' => json_encode([]),
                'is_featured' => 0, 'featured_order' => 0, 'image' => 'assets/img/scenes/'.$t['img'].'.jpg',
                'seo_title' => $t['seo_title'], 'seo_description' => $t['seo_description'],
                'admin_notes' => 'Added on request of the owner. Check duration, meeting point and inclusions, and add real photos and prices.',
                'sort_order' => 30 + $i, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
    }
};
