<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Adds the ten Zanzibar day-tour packages supplied by the owner (German, detailed).
     * No prices are invented: every tour is "on request" and the price notes explain how the price is formed.
     */
    public function up(): void
    {
        $now = now();
        if (! DB::table('categories')->exists()) {
            return; // fresh install: categories do not exist yet
        }

        $cat = fn (string $slug) => DB::table('categories')->where('slug', $slug)->value('id') ?: null;

        // ---- destinations (only if missing) ----
        $dests = [
            ['Nungwi', 'zanzibar', 'beach', 'Fischerdorf an der Nordspitze Sansibars – bekannt für Strände, Dhau-Bau und das Baraka Natural Aquarium.'],
            ['Kendwa', 'zanzibar', 'beach', 'Langer weißer Sandstrand im Nordwesten Sansibars – berühmt für seine Sonnenuntergänge und Wassersport.'],
            ['Mtende', 'zanzibar', 'beach', 'Ruhiger Strand an der Südostküste Sansibars mit klarem Wasser und wenig Trubel.'],
            ['Nakupenda-Sandbank', 'zanzibar', 'beach', 'Sandbank im Indischen Ozean vor Stone Town – erreichbar nur per Boot.'],
            ['Unguja Ukuu', 'zanzibar', 'jozani', 'Dorf an der Südwestküste Sansibars mit Mangroven, Fischerbooten und einer langen Handelsgeschichte.'],
            ['Jambiani', 'zanzibar', 'spiritual', 'Dorf an der Südostküste – Ausgangspunkt für die Kuumbi-Höhle und weitere kulturelle Orte.'],
        ];
        foreach ($dests as $i => [$name, $region, $img, $summary]) {
            $slug = slugify($name);
            if (! DB::table('destinations')->where('slug', $slug)->exists()) {
                DB::table('destinations')->insert(['name' => $name, 'slug' => $slug, 'region' => $region, 'summary' => $summary, 'description' => '<p>'.e($summary).'</p>', 'image' => 'assets/img/scenes/'.$img.'.jpg', 'is_published' => 1, 'sort_order' => 40 + $i, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $dst = fn (?string $name) => $name ? (DB::table('destinations')->where('slug', slugify($name))->value('id') ?: null) : null;

        $t = 'assets/img/tours/';
        $s = 'assets/img/scenes/';
        $sun = '<li>Sonnenschutz (Creme, Hut, Sonnenbrille), Badekleidung und ein Handtuch mitbringen.</li>';
        $sea = '<li>Der Ablauf hängt von Wetter, Wellengang und Gezeiten ab. Wir passen Route und Reihenfolge flexibel an – Ihre Sicherheit geht vor.</li>';
        $notes = 'Der Preis richtet sich nach der Teilnehmerzahl und den gewählten Aktivitäten. Sie erhalten den genauen Preis zusammen mit unserer persönlichen Bestätigung.';

        $tours = [
            // 1 ------------------------------------------------------------------------------------------------------
            [
                'title' => 'Blue Safari: Ganztagestour mit der Dhau', 'cat' => 'bootsausfluege-sansibar', 'dest' => 'Menai Bay', 'img' => $s.'beach.jpg',
                'gallery' => [[$t.'blue-safari-fruechte.jpg', 'Frische tropische Früchte an Bord der Dhau']], 'featured' => 1, 'duration' => 'Ganzer Tag',
                'summary' => 'Ein ganzer Tag auf dem Indischen Ozean: Sandbank, Schnorcheln, Meeresfrüchte-Lunch, Baobab-Baum, Seesterne und die natürliche Blue Lagoon.',
                'description' => '<p>Die Blue Safari ist einer der beliebtesten Bootsausflüge auf Sansibar – und ein richtiger Tag am Meer. Sie fahren mit einem großen Holzboot (Dhau) hinaus auf das türkisfarbene Wasser, halten an einer Sandbank, schnorcheln über bunten Korallen und genießen frische tropische Früchte.</p><p>Mittags erwartet Sie ein Essen mit frischen Meeresfrüchten. Danach geht es weiter zu einer kleinen Insel mit einem alten Baobab-Baum, zu Seesternen im flachen Wasser und zur Blue Lagoon – einem natürlichen Schwimmbecken, in dem Sie im ruhigen, klaren Wasser baden können.</p><p>Die Tour führt in der Regel an der Südwestküste Sansibars entlang. Treffpunkt, Abholung und genaue Route stimmen wir persönlich mit Ihnen ab – und passen sie an Wetter und Gezeiten an.</p>',
                'highlights' => "Bootsfahrt mit einer traditionellen Dhau\nSandbank mitten im Meer\nSchnorcheln und Unterwasserwelt entdecken\nMeeresfrüchte-Lunch\nFrische tropische Früchte\nBaobab-Baum auf der Insel\nSeesterne im flachen Wasser\nSchwimmen in der natürlichen Blue Lagoon",
                'included' => "Bootsfahrt mit der Dhau (ganztägig)\nSchnorchelausrüstung (nach Absprache)\nMeeresfrüchte-Lunch\nFrische tropische Früchte\nTrinkwasser\nHotelabholung nach Absprache",
                'excluded' => "Getränke außerhalb des Programms\nUnterwasserfotos und persönliche Ausgaben\nTrinkgelder\nEintritte oder Gebühren vor Ort (falls nicht anders vereinbart)",
                'practical' => '<ul>'.$sun.'<li>Wasserschuhe sind für die Sandbank und die Seesterne praktisch.</li><li>Wer leicht seekrank wird, nimmt vorab ein passendes Mittel und sitzt mittig im Boot.</li>'.$sea.'<li>Wertsachen und Kamera in einer wasserdichten Tasche mitnehmen.</li></ul>',
                'itinerary' => [
                    ['Abholung und Fahrt zum Hafen', 'Wir holen Sie nach Absprache im Hotel ab und fahren zum Startpunkt der Bootstour. Dort werden Sie begrüßt und erhalten eine kurze Sicherheitseinweisung.'],
                    ['Bootsfahrt und Sandbank', 'Mit der großen Dhau geht es hinaus auf den Ozean. An der Sandbank halten wir an – zum Spazieren, Baden und für Fotos. Dazu gibt es frische tropische Früchte.'],
                    ['Schnorcheln', 'Über den Korallen sehen Sie bunte Fische und die Unterwasserwelt. Die Ausrüstung wird erklärt; auch für Anfänger ist das Schnorcheln gut machbar.'],
                    ['Meeresfrüchte-Lunch', 'Am Mittag genießen Sie ein frisch zubereitetes Essen mit Meeresfrüchten direkt am Wasser.'],
                    ['Baobab, Seesterne und Blue Lagoon', 'Nach dem Essen besuchen wir den alten Baobab-Baum, sehen Seesterne im flachen Wasser und baden in der Blue Lagoon, einem natürlichen Schwimmbecken.'],
                    ['Rückfahrt', 'Am Nachmittag fahren wir zurück an Land und anschließend zu Ihrem Hotel.'],
                ],
                'faqs' => [
                    ['Muss ich schwimmen können?', 'Zum Schnorcheln tragen Sie eine Schwimmweste; trotzdem sollten Sie sich im Wasser wohlfühlen. Sagen Sie uns vorab Bescheid – wir stimmen die Aktivitäten auf Ihre Gruppe ab.'],
                    ['Ist die Tour für Kinder geeignet?', 'Ja, in der Regel gut für Familien. Bitte geben Sie bei der Anfrage das Alter der Kinder an, damit wir Schwimmwesten und Ablauf passend planen.'],
                    ['Gibt es auch vegetarisches Essen?', 'Das Hauptessen besteht aus Meeresfrüchten. Teilen Sie uns Ernährungswünsche oder Allergien bitte bei der Anfrage mit – wir klären vorab, was möglich ist.'],
                    ['Was passiert bei schlechtem Wetter?', 'Die Tour hängt von Wetter, Wind und Gezeiten ab. Ist sie nicht sicher durchführbar, schlagen wir Ihnen einen anderen Tag oder eine Alternative vor.'],
                ],
                'seo' => ['Blue Safari Sansibar – Ganztagestour mit Dhau, Sandbank & Lunch', 'Blue Safari auf Sansibar: Dhau-Fahrt, Sandbank, Schnorcheln, Meeresfrüchte-Lunch, Baobab, Seesterne und Blue Lagoon – privat geplant.'],
                'max' => 15,
            ],
            // 2 ------------------------------------------------------------------------------------------------------
            [
                'title' => 'Mnemba Island: Delfine, Schnorcheln & Sandbank', 'cat' => 'bootsausfluege-sansibar', 'dest' => 'Mnemba-Atoll', 'img' => $t.'mnemba-sandbank.jpg',
                'gallery' => [[$t.'mnemba-boot.jpg', 'Türkisfarbenes Wasser und Sandbank vor Mnemba Island']], 'featured' => 1, 'duration' => 'Halbtag',
                'summary' => 'Halbtagestour mit dem kleinen Boot rund um Mnemba Island: Schnorcheln, mit etwas Glück Delfine, frische Früchte und Entspannen auf der Sandbank.',
                'description' => '<p>Mnemba Island liegt vor der Nordostküste Sansibars und ist von klarem, türkisfarbenem Wasser und einem lebendigen Korallenriff umgeben. Mit einem kleinen Boot fahren wir hinaus, schnorcheln über dem Riff und halten Ausschau nach Delfinen, die in dieser Gegend häufig zu sehen sind.</p><p>Wenn die Gezeiten es erlauben, legen wir an einer Sandbank an, um im flachen Wasser zu baden, frische tropische Früchte zu essen und einfach zu entspannen. Ob und wie lange die Sandbank sichtbar ist, hängt von Ebbe und Flut ab – wir planen den Zeitpunkt entsprechend.</p><p>Wichtig zu wissen: Die Insel selbst ist ein privates Gelände und kann in der Regel nicht betreten werden. Das Erlebnis spielt sich auf dem Wasser, am Riff und an der Sandbank ab. Delfinsichtungen sind Wildtierbegegnungen und können nicht garantiert werden.</p>',
                'highlights' => "Kleines Boot rund um Mnemba Island\nSchnorcheln am Korallenriff\nChance auf Delfine in freier Wildbahn\nFrische tropische Früchte\nEntspannen auf der Sandbank (je nach Gezeiten)",
                'included' => "Bootsfahrt (Halbtag)\nSchnorchelausrüstung (nach Absprache)\nFrische tropische Früchte\nTrinkwasser\nHotelabholung nach Absprache",
                'excluded' => "Eintritt in das Meeresschutzgebiet (falls nicht anders vereinbart)\nMittagessen\nTrinkgelder und persönliche Ausgaben",
                'practical' => '<ul>'.$sun.'<li>Die Sandbank ist nur bei passendem Wasserstand zugänglich. Der beste Zeitpunkt richtet sich nach Ebbe und Flut.</li><li>Delfine lassen sich nicht auf Wunsch finden. Wir halten Abstand und verhalten uns respektvoll gegenüber den Tieren.</li>'.$sea.'</ul>',
                'itinerary' => [
                    ['Abholung und Fahrt zur Küste', 'Wir holen Sie nach Absprache ab und fahren zum Startpunkt an der Nordostküste, wo das Boot auf Sie wartet.'],
                    ['Bootsfahrt nach Mnemba', 'Mit dem kleinen Boot fahren wir zum Mnemba-Atoll. Unterwegs halten wir Ausschau nach Delfinen.'],
                    ['Schnorcheln am Riff', 'Im klaren Wasser schnorcheln Sie über Korallen und zwischen bunten Fischen. Ihr Guide zeigt Ihnen die schönsten Stellen.'],
                    ['Sandbank und Früchte', 'Je nach Gezeiten legen wir an der Sandbank an, baden, genießen frische tropische Früchte und entspannen.'],
                    ['Rückfahrt', 'Nach dem Ausflug geht es zurück an die Küste und anschließend zu Ihrem Hotel.'],
                ],
                'faqs' => [
                    ['Kann ich auf Mnemba Island an Land gehen?', 'In der Regel nicht – die Insel ist privates Gelände. Das Programm findet auf dem Wasser, am Riff und an der Sandbank statt.'],
                    ['Sehe ich garantiert Delfine?', 'Nein. Delfine sind wilde Tiere. Die Chancen sind in der Region gut, eine Garantie gibt es aber nicht. Wir verhalten uns rücksichtsvoll und halten Abstand.'],
                    ['Wann ist die beste Zeit für die Tour?', 'Das hängt von Ebbe und Flut ab, vor allem für die Sandbank. Wir nennen Ihnen bei der Bestätigung die passende Startzeit für Ihr Reisedatum.'],
                    ['Wie lange dauert die Tour?', 'Etwa einen halben Tag. Die genaue Dauer hängt von Anfahrt, Gezeiten und Ihrem Wunsch ab.'],
                ],
                'seo' => ['Mnemba Island Tour Sansibar – Delfine, Schnorcheln, Sandbank', 'Halbtagestour nach Mnemba Island: Schnorcheln, Delfine mit etwas Glück, Früchte und Sandbank – privat und auf Deutsch geplant.'],
                'max' => 8,
            ],
            // 3 ------------------------------------------------------------------------------------------------------
            [
                'title' => 'Schildkröten: Baraka Aquarium & Salaam Cave', 'cat' => 'natur-tierwelt-sansibar', 'dest' => 'Nungwi', 'img' => $s.'beach.jpg',
                'gallery' => [], 'featured' => 0, 'duration' => 'Je nach Auswahl (Halbtag möglich)',
                'summary' => 'Meeresschildkröten hautnah erleben: schwimmen, beobachten und füttern – im Baraka Natural Aquarium in Nungwi oder in der Salaam Cave bei Kizimkazi.',
                'description' => '<p>Auf dieser Tour kommen Sie Meeresschildkröten ganz nah. Sie können zwischen zwei besonderen Orten wählen oder beide verbinden.</p><p><strong>Baraka Natural Aquarium in Nungwi:</strong> In einer natürlichen Lagune im Norden der Insel leben Meeresschildkröten. Sie beobachten die Tiere, erfahren, wie sie leben und geschützt werden, schwimmen mit ihnen und dürfen sie füttern.</p><p><strong>Salaam Cave in Kizimkazi:</strong> An der Südküste liegt eine natürliche Höhle mit Meerwasser, in der Sie ebenfalls Schildkröten sehen und schwimmen können. Die Umgebung ist ruhig und eignet sich gut für Fotos.</p><p>Beide Orte liegen weit auseinander (Nordspitze und Südküste). Wir beraten Sie gern, welche Kombination zu Ihrer Reiseroute passt, und planen Fahrzeit und Ablauf entsprechend.</p>',
                'highlights' => "Meeresschildkröten sehen und mit ihnen schwimmen\nSchildkröten füttern\nBaraka Natural Aquarium in Nungwi\nSalaam Cave in Kizimkazi\nInfos zum Schutz der Tiere",
                'included' => "Private Begleitung durch einen Guide\nTransfer nach Absprache\nTrinkwasser",
                'excluded' => "Eintritt bzw. Gebühren der Schildkröten-Stationen (Preise vor Ort oder nach Absprache)\nFutter für die Schildkröten (falls nicht anders vereinbart)\nTrinkgelder",
                'practical' => '<ul>'.$sun.'<li>Berühren Sie die Tiere nur nach den Hinweisen der Betreuer – so bleiben sie gesund und entspannt.</li><li>Keine Sonnencreme mit schädlichen Inhaltsstoffen im Wasser verwenden; riffsichere Sonnencreme ist ideal.</li><li>Die Wasserbedingungen in der Höhle hängen von den Gezeiten ab.</li></ul>',
                'itinerary' => [
                    ['Abholung', 'Wir holen Sie nach Absprache im Hotel ab. Gemeinsam legen wir fest, ob Sie Nungwi, Kizimkazi oder beides besuchen.'],
                    ['Baraka Natural Aquarium (Nungwi)', 'Sie lernen die Schildkröten kennen, hören, wie sie geschützt werden, schwimmen mit ihnen und füttern sie unter Anleitung.'],
                    ['Salaam Cave (Kizimkazi)', 'In der natürlichen Höhle sehen Sie Schildkröten im klaren Wasser, schwimmen und machen Fotos.'],
                    ['Rückfahrt', 'Am Ende bringen wir Sie sicher zurück zu Ihrem Hotel.'],
                ],
                'faqs' => [
                    ['Welchen Ort sollte ich wählen?', 'Das Baraka Natural Aquarium in Nungwi liegt im Norden, die Salaam Cave in Kizimkazi im Süden. Wir empfehlen den Ort, der näher an Ihrem Hotel liegt – oder planen auf Wunsch eine längere Tour mit beiden.'],
                    ['Darf ich die Schildkröten anfassen?', 'Nur so, wie es die Betreuer vor Ort erlauben. Das Wohl der Tiere geht immer vor.'],
                    ['Ist die Tour für Kinder geeignet?', 'Ja, die meisten Kinder lieben es. Bitte nennen Sie uns das Alter, damit wir Schwimmwesten und Wassertiefe berücksichtigen.'],
                ],
                'seo' => ['Schildkröten Sansibar – Baraka Aquarium Nungwi & Salaam Cave', 'Mit Meeresschildkröten schwimmen und sie füttern: Baraka Natural Aquarium in Nungwi und Salaam Cave in Kizimkazi – privat geplant.'],
                'max' => 12,
            ],
            // 4 ------------------------------------------------------------------------------------------------------
            [
                'title' => 'Mtende Beach: Baden, Entspannen & tropische Früchte', 'cat' => 'strand-erlebnisse-sansibar', 'dest' => 'Mtende', 'img' => $s.'beach.jpg',
                'gallery' => [], 'featured' => 0, 'duration' => 'Halbtag bis Tag (nach Absprache)',
                'summary' => 'Ein ruhiger Tag an einem der schönsten Strände im Südosten Sansibars – schwimmen, entspannen und frische tropische Früchte probieren.',
                'description' => '<p>Mtende liegt an der Südostküste Sansibars und ist ein ruhiger Strand mit feinem Sand und klarem Wasser – ideal, wenn Sie dem Trubel entfliehen möchten. Hier gibt es keine große Hotelkulisse, dafür Platz zum Spazieren, Baden und Nichtstun.</p><p>Sie verbringen den Tag ganz nach Ihrem Tempo: schwimmen, im Sand liegen, die Küste entlanglaufen und Fotos machen. Dazu probieren Sie frische tropische Früchte wie Mango, Ananas, Wassermelone oder Passionsfrucht – je nach Saison.</p><p>Wegen Ebbe und Flut verändert sich das Strandbild an der Ostküste stark. Bei Ebbe zieht sich das Wasser weit zurück, bei Flut ist Baden bequem möglich. Wir planen Ihren Besuch entsprechend und kombinieren ihn auf Wunsch mit einem Dorfbesuch oder einem Stopp an einem anderen Ort der Südküste.</p>',
                'highlights' => "Ruhiger Strand an der Südostküste\nSchwimmen im klaren Wasser\nEntspannen ohne Menschenmassen\nFrische tropische Früchte probieren\nGute Fotomotive",
                'included' => "Private Begleitung durch einen Guide\nTransfer nach Absprache\nFrische tropische Früchte\nTrinkwasser",
                'excluded' => "Mittagessen und Getränke vor Ort (falls nicht anders vereinbart)\nTrinkgelder",
                'practical' => '<ul>'.$sun.'<li>An der Ostküste verändert sich das Wasser mit den Gezeiten stark – Baden ist am besten bei Flut möglich.</li><li>Wasserschuhe helfen bei Ebbe auf felsigem Grund.</li><li>Nehmen Sie etwas Bargeld für kleine Einkäufe vor Ort mit.</li></ul>',
                'itinerary' => [
                    ['Abholung und Fahrt in den Südosten', 'Wir holen Sie nach Absprache im Hotel ab und fahren entlang der Küstenstraße nach Mtende.'],
                    ['Zeit am Strand', 'Sie schwimmen, spazieren oder entspannen. Ihr Guide ist da, wenn Sie Fragen haben oder etwas Besonderes sehen möchten.'],
                    ['Früchte probieren', 'Wir servieren frische tropische Früchte der Saison – eine gute Gelegenheit, neue Geschmäcker kennenzulernen.'],
                    ['Rückfahrt', 'Am Nachmittag oder Abend fahren wir zurück zu Ihrem Hotel.'],
                ],
                'faqs' => [
                    ['Kann ich bei Ebbe schwimmen?', 'Bei Ebbe zieht sich das Wasser weit zurück. Wir planen Ihren Besuch nach Möglichkeit zur Flut, damit das Baden angenehm ist.'],
                    ['Gibt es Restaurants am Strand?', 'Es gibt wenige einfache Möglichkeiten. Auf Wunsch planen wir ein Mittagessen in der Nähe – sagen Sie uns einfach Bescheid.'],
                    ['Kann ich die Tour mit anderen Orten kombinieren?', 'Ja. Häufig verbinden Gäste Mtende mit einem Dorfbesuch, der Kuumbi-Höhle oder Kizimkazi. Wir beraten Sie gern.'],
                ],
                'seo' => ['Mtende Beach Sansibar – Strandtag mit tropischen Früchten', 'Ruhiger Strandtag am Mtende Beach im Südosten Sansibars: Baden, Entspannen und frische tropische Früchte – privat geplant.'],
                'max' => 15,
            ],
            // 5 ------------------------------------------------------------------------------------------------------
            [
                'title' => 'Dorftour auf Sansibar: Alltag, Kultur & Begegnungen', 'cat' => 'kulturtouren-sansibar', 'dest' => null, 'img' => $s.'spice.jpg',
                'gallery' => [], 'featured' => 0, 'duration' => 'Halbtag (nach Absprache)',
                'summary' => 'Erleben Sie das echte Leben auf Sansibar: traditionelle Häuser, Märkte, Begegnungen mit Einheimischen und Einblicke in Kultur und Alltag.',
                'description' => '<p>Abseits der Hotels und Strände liegt das alltägliche Sansibar: Dörfer mit Lehmhäusern und Palmendächern, kleine Läden, lebhafte Märkte und Menschen, die ihr Leben mit Landwirtschaft, Fischerei und Handwerk bestreiten. Auf dieser Tour lernen Sie diese Seite der Insel kennen.</p><p>Sie besuchen ein oder mehrere Dörfer, sehen traditionelle Häuser, lernen, wie die Menschen leben und arbeiten, und kommen mit Einheimischen ins Gespräch. Ihr Guide erklärt Ihnen Bräuche, Religion, Essen und Alltag und übersetzt, wenn Sie Fragen stellen möchten.</p><p>Wir achten darauf, respektvoll zu besuchen: Fotos von Menschen machen wir nur, wenn sie einverstanden sind, und wir halten uns an die Regeln vor Ort. So bleibt der Besuch für Gäste und Dorfbewohner ein gutes Erlebnis.</p>',
                'highlights' => "Besuch traditioneller Dörfer\nBegegnungen mit Einheimischen\nTraditionelle Häuser und Handwerk\nLokale Läden und Märkte\nEinblicke in Kultur, Religion und Alltag",
                'included' => "Private Führung mit ortskundigem Guide\nTransfer nach Absprache\nTrinkwasser",
                'excluded' => "Einkäufe auf dem Markt\nFreiwillige Spenden für das Dorf\nTrinkgelder",
                'practical' => '<ul><li>Bitte kleiden Sie sich respektvoll: Schultern und Knie bedeckt, Frauen gern mit leichtem Tuch.</li><li>Fotografieren Sie Menschen nur nach Erlaubnis.</li><li>Bequeme Schuhe, Sonnenschutz und Wasser einpacken.</li><li>Etwas Bargeld für kleine Einkäufe oder Spenden ist praktisch.</li></ul>',
                'itinerary' => [
                    ['Abholung', 'Wir holen Sie nach Absprache im Hotel ab und fahren aufs Land.'],
                    ['Dorfrundgang', 'Sie gehen mit Ihrem Guide durch das Dorf, sehen traditionelle Häuser und lernen, wie die Menschen leben.'],
                    ['Begegnungen und Handwerk', 'Sie treffen Einheimische, sehen alltägliche Arbeiten und erfahren mehr über Bräuche und Kultur.'],
                    ['Markt und Läden', 'Wir besuchen lokale Läden und Märkte – ein guter Ort für kleine Mitbringsel.'],
                    ['Rückfahrt', 'Wir fahren zurück zu Ihrem Hotel.'],
                ],
                'faqs' => [
                    ['Ist die Tour respektvoll gegenüber den Dorfbewohnern?', 'Ja. Wir besuchen mit Einverständnis, fotografieren Menschen nur nach Erlaubnis und halten uns an die örtlichen Regeln.'],
                    ['Kann ich etwas mitbringen?', 'Eine kleine Spende oder Dinge für die Schule im Dorf werden geschätzt. Sprechen Sie uns vorab an, was sinnvoll ist.'],
                    ['Lässt sich die Tour mit anderen Besuchen verbinden?', 'Ja, zum Beispiel mit einer Gewürzfarm, einem Strandbesuch oder Jozani-Wald.'],
                ],
                'seo' => ['Dorftour Sansibar – Alltag, Kultur & Begegnungen', 'Privat geführte Dorftour auf Sansibar: traditionelle Häuser, Märkte und Begegnungen mit Einheimischen – respektvoll und auf Deutsch.'],
                'max' => 15,
            ],
            // 6 ------------------------------------------------------------------------------------------------------
            [
                'title' => 'Nakupenda Sandbank: Strandtag mit Meeresfrüchte-Lunch', 'cat' => 'strand-erlebnisse-sansibar', 'dest' => 'Nakupenda-Sandbank', 'img' => $t.'nakupenda-boot.jpg',
                'gallery' => [], 'featured' => 1, 'duration' => 'Halbtag (nach Absprache)',
                'summary' => 'Weißer Sand, türkisfarbenes Wasser und ein Meeresfrüchte-Lunch mitten im Ozean: ein entspannter Tag auf der Nakupenda-Sandbank vor Stone Town.',
                'description' => '<p>Nakupenda bedeutet auf Swahili „Ich liebe dich“ – und der Name passt: Die Sandbank liegt vor Stone Town mitten im Indischen Ozean und gehört zu den schönsten Orten Sansibars. Je nach Wasserstand erscheint ein langer, weißer Streifen Sand, umgeben von klarem, türkisfarbenem Wasser.</p><p>Wir fahren mit dem Boot hinaus, und Sie verbringen die Zeit nach Lust und Laune: im flachen Wasser baden, am Strand liegen, den Himmel und das Meer genießen. Zum Mittag gibt es ein frisch zubereitetes Essen mit Meeresfrüchten, dazu frische tropische Früchte.</p><p>Die Sandbank ist nur bei passendem Wasserstand voll sichtbar. Wir wählen die Abfahrtszeit nach den Gezeiten, damit Sie möglichst viel Zeit an Land haben. Auf der Sandbank gibt es wenig Schatten – Sonnenschutz ist wichtig.</p>',
                'highlights' => "Weiße Sandbank mitten im Ozean\nBaden im klaren Wasser\nMeeresfrüchte-Lunch\nFrische tropische Früchte\nTolle Fotomotive und Sonnenschein",
                'included' => "Bootsfahrt zur Sandbank und zurück\nMeeresfrüchte-Lunch\nFrische tropische Früchte\nTrinkwasser\nHotelabholung nach Absprache",
                'excluded' => "Zusätzliche Getränke\nGebühr für das Meeresschutzgebiet (falls nicht anders vereinbart)\nTrinkgelder",
                'practical' => '<ul>'.$sun.'<li>Auf der Sandbank gibt es wenig natürlichen Schatten – Schirm oder Hut empfohlen.</li><li>Wasserschuhe sind sinnvoll, weil der Untergrund Muscheln enthalten kann.</li>'.$sea.'<li>Teilen Sie uns Allergien (zum Beispiel gegen Meeresfrüchte) bitte bei der Anfrage mit.</li></ul>',
                'itinerary' => [
                    ['Abholung und Bootsstart', 'Wir holen Sie nach Absprache im Hotel ab und fahren zum Hafen bei Stone Town, wo das Boot auf Sie wartet.'],
                    ['Fahrt zur Sandbank', 'Mit dem Boot geht es in kurzer Zeit zur Nakupenda-Sandbank. Die Fahrt bietet schöne Ausblicke auf Stone Town und das Meer.'],
                    ['Zeit auf der Sandbank', 'Sie baden, liegen im Sand und genießen die Ruhe. Dazu gibt es frische tropische Früchte.'],
                    ['Meeresfrüchte-Lunch', 'Am Mittag wird auf der Sandbank ein frisch zubereitetes Essen mit Meeresfrüchten serviert.'],
                    ['Rückfahrt', 'Am Nachmittag fahren wir zurück an Land und bringen Sie zu Ihrem Hotel.'],
                ],
                'faqs' => [
                    ['Ist die Sandbank immer sichtbar?', 'Nein. Bei Flut wird sie kleiner. Wir planen die Abfahrt nach den Gezeiten, damit Sie möglichst viel Zeit an Land haben.'],
                    ['Gibt es Schatten?', 'Es gibt nur wenig Schatten. Bringen Sie Sonnenschutz und Kopfbedeckung mit.'],
                    ['Kann ich auch Vegetarisches essen?', 'Das Essen besteht aus Meeresfrüchten. Bitte nennen Sie uns Wünsche und Allergien bei der Anfrage – wir klären, was möglich ist.'],
                ],
                'seo' => ['Nakupenda Sandbank Sansibar – Strandtag mit Lunch', 'Ausflug zur Nakupenda-Sandbank: weißer Sand, türkisfarbenes Wasser, Meeresfrüchte-Lunch und tropische Früchte – privat geplant.'],
                'max' => 15,
            ],
            // 7 ------------------------------------------------------------------------------------------------------
            [
                'title' => 'Kendwa Beach: Wassersport & Sonnenuntergang', 'cat' => 'strand-erlebnisse-sansibar', 'dest' => 'Kendwa', 'img' => $s.'beach.jpg',
                'gallery' => [], 'featured' => 1, 'duration' => 'Halber bis ganzer Tag (nach Absprache)',
                'summary' => 'Ein Tag am weißen Sandstrand von Kendwa: Baden, Wassersport wie Jetski und Kayak und zum Abschluss eine Bootsfahrt in den Sonnenuntergang.',
                'description' => '<p>Kendwa liegt im Nordwesten Sansibars und ist für seinen langen, feinen, weißen Sandstrand bekannt. Das Wasser ist klar und bleibt – anders als an manchen anderen Küsten – auch bei Ebbe gut zum Baden geeignet.</p><p>Hier verbringen Sie den Tag ganz nach Ihrem Wunsch: entspannen, schwimmen, am Strand spazieren oder aktiv werden. Je nach Verfügbarkeit stehen verschiedene Wassersport-Angebote zur Wahl, zum Beispiel Jetski, Fahrten mit dem Jet-Sea-Car und Kayak.</p><p>Am späten Nachmittag legen wir den Ausflug auf den Sonnenuntergang: Kendwa ist besonders berühmt für seine Abendstimmung. Auf Wunsch genießen Sie sie bei einer Bootsfahrt (Sunset Cruise) auf dem Wasser.</p>',
                'highlights' => "Langer, weißer Sandstrand\nKlares Wasser, auch bei Ebbe zum Baden\nWassersport: Jetski, Jet-Sea-Car, Kayak\nSunset Cruise mit dem Boot\nTraumhafter Sonnenuntergang",
                'included' => "Private Begleitung durch einen Guide\nTransfer nach Absprache\nTrinkwasser",
                'excluded' => "Wassersport-Aktivitäten und Sunset Cruise (werden vor Ort oder nach Absprache gebucht)\nEssen und Getränke am Strand\nTrinkgelder",
                'practical' => '<ul>'.$sun.'<li>Wassersport hängt von Wind, Wetter und Verfügbarkeit ab. Bitte beachten Sie die Sicherheitshinweise der Anbieter.</li><li>Für Jetski gelten Altersgrenzen und Sicherheitsregeln – wir informieren Sie vorab.</li><li>Für den Sonnenuntergang eine leichte Jacke mitnehmen, da es abends frischer wird.</li></ul>',
                'itinerary' => [
                    ['Abholung und Fahrt nach Norden', 'Wir holen Sie nach Absprache im Hotel ab und fahren zur Nordwestküste.'],
                    ['Strandzeit in Kendwa', 'Sie baden, liegen im weißen Sand und genießen die Aussicht. Auf Wunsch machen Sie einen Spaziergang am langen Strand.'],
                    ['Wassersport', 'Probieren Sie – je nach Wunsch und Verfügbarkeit – Jetski, Jet-Sea-Car oder Kayak aus.'],
                    ['Sunset Cruise', 'Am Abend fahren wir mit dem Boot aufs Meer und erleben den Sonnenuntergang vom Wasser aus.'],
                    ['Rückfahrt', 'Nach Sonnenuntergang bringen wir Sie sicher zurück zu Ihrem Hotel.'],
                ],
                'faqs' => [
                    ['Welche Wassersport-Aktivitäten gibt es?', 'Je nach Verfügbarkeit: Jetski, Jet-Sea-Car und Kayak. Die Preise richten sich nach dem Anbieter und werden vor Ort oder vorab nach Absprache genannt.'],
                    ['Ist die Sunset Cruise inklusive?', 'Sie ist ein optionales Extra. Sagen Sie uns bei der Anfrage, ob Sie sie dazubuchen möchten.'],
                    ['Wann ist die beste Zeit für Kendwa?', 'Das ganze Jahr ist möglich. Für besonders klare Sonnenuntergänge bietet sich die trockenere Jahreszeit an.'],
                ],
                'seo' => ['Kendwa Beach Sansibar – Strand, Wassersport & Sunset Cruise', 'Ein Tag in Kendwa: weißer Strand, Jetski, Kayak und Sunset Cruise – privat geplant auf Deutsch.'],
                'max' => 15,
            ],
            // 8 ------------------------------------------------------------------------------------------------------
            [
                'title' => 'Fischertour auf Sansibar: Angeln im Indischen Ozean', 'cat' => 'bootsausfluege-sansibar', 'dest' => null, 'img' => $s.'dhow.jpg',
                'gallery' => [], 'featured' => 0, 'duration' => 'Je nach Paket (Halbtag bis Tag)',
                'summary' => 'Ein echtes Fischer-Erlebnis auf dem Indischen Ozean: mit dem Boot hinausfahren, traditionelle oder Hochsee-Angeltechniken ausprobieren und die Küste vom Wasser erleben.',
                'description' => '<p>Fischerei gehört seit Jahrhunderten zum Leben auf Sansibar. Auf dieser Tour fahren Sie mit einem Fischerboot hinaus aufs Meer und probieren selbst aus, wie man Fische fängt – entweder auf traditionelle Art mit den Fischern oder beim Hochseeangeln, je nach Paket und Wunsch.</p><p>Ihre Begleiter zeigen Ihnen die Techniken, die sie seit Jahren nutzen, erklären, welche Fische in den Gewässern vor Sansibar vorkommen, und geben Ihnen Tipps für den Fang. Auch wer noch nie geangelt hat, kommt problemlos mit. Nebenbei genießen Sie die Küste, das Meer und die Stille auf dem Wasser.</p><p>Ob Sie fangen, was Sie sich wünschen, hängt – wie bei jedem Angelausflug – von Wetter, Strömung und Glück ab. Dauer, Fanggebiet und Umfang des Pakets besprechen wir vorab persönlich mit Ihnen.</p>',
                'highlights' => "Bootsfahrt mit Fischern\nTraditionelles oder Hochsee-Angeln (nach Paket)\nTechniken der lokalen Fischer kennenlernen\nSchöne Ausblicke auf Küste und Meer\nGute Fotomotive",
                'included' => "Bootsfahrt\nAngelausrüstung (nach Absprache)\nBegleitung durch erfahrene Fischer bzw. Guide\nTrinkwasser",
                'excluded' => "Zubereitung oder Mitnahme des Fangs (nur nach Absprache)\nVerpflegung (falls nicht anders vereinbart)\nTrinkgelder",
                'practical' => '<ul>'.$sun.'<li>Leichte, schnell trocknende Kleidung und rutschfeste Schuhe sind sinnvoll.</li><li>Wer leicht seekrank wird, nimmt vorab ein geeignetes Mittel.</li>'.$sea.'<li>Der Fang kann nicht garantiert werden.</li></ul>',
                'itinerary' => [
                    ['Abholung und Start', 'Wir holen Sie nach Absprache ab und bringen Sie zum Hafen bzw. Strand, wo das Fischerboot bereitliegt.'],
                    ['Hinausfahren aufs Meer', 'Mit dem Boot fahren wir zu den Fanggründen. Unterwegs erklären Ihnen die Fischer das Meer und seine Besonderheiten.'],
                    ['Angeln', 'Sie probieren traditionelle Methoden oder das Hochseeangeln aus. Die Fischer helfen und geben Tipps.'],
                    ['Pause auf dem Wasser', 'Zwischendurch bleibt Zeit für Wasser, einen Snack und den Blick aufs Meer.'],
                    ['Rückfahrt', 'Wir fahren zurück an Land und bringen Sie anschließend zu Ihrem Hotel.'],
                ],
                'faqs' => [
                    ['Brauche ich Angelerfahrung?', 'Nein. Die Fischer zeigen Ihnen alles Schritt für Schritt.'],
                    ['Bekomme ich meinen Fang mit?', 'Das besprechen wir vorab. Oft lässt sich der Fang in einem Restaurant in der Nähe zubereiten – das ist aber nicht in jedem Paket enthalten.'],
                    ['Ist die Tour für Kinder geeignet?', 'Mit Schwimmweste und Begleitung ja, abhängig von Alter und Seegang. Bitte nennen Sie uns das Alter bei der Anfrage.'],
                ],
                'seo' => ['Fischertour Sansibar – Angeln im Indischen Ozean', 'Angeln mit lokalen Fischern vor Sansibar: Bootsfahrt, traditionelle Techniken oder Hochseeangeln – privat geplant.'],
                'max' => 8,
            ],
            // 9 ------------------------------------------------------------------------------------------------------
            [
                'title' => 'Kajak-Tour: Mangroven, Schnorcheln & Insel-Lunch', 'cat' => 'natur-tierwelt-sansibar', 'dest' => 'Unguja Ukuu', 'img' => $t.'kayak-mangroven.jpg',
                'gallery' => [
                    [$t.'kayak-lagune.jpg', 'Kajaks zwischen Mangroveninseln'],
                    [$t.'mangroven-wasser.jpg', 'Ruhiges Wasser zwischen Mangroven'],
                    [$t.'mangroven-baum.jpg', 'Mangroven an der Südwestküste Sansibars'],
                    [$t.'mangroven-ufer.jpg', 'Mangrovenwald im Gezeitenbereich'],
                ],
                'featured' => 1, 'duration' => 'Ganzer Tag',
                'summary' => 'Ganztägiges Abenteuer an der Südwestküste: mit dem Kajak durch Mangroven, schnorcheln, versteckte Strände entdecken und Lunch auf einer kleinen Insel.',
                'description' => '<p>Diese Tour führt Sie ab Hotel zur Südwestküste nach Unguja Ukuu. Dort beginnt ein Tag voller Natur: Sie paddeln mit dem Kajak durch Mangrovenwälder, deren Wurzeln im klaren, ruhigen Wasser stehen, und entdecken Ecken der Insel, die die meisten Besucher nie sehen.</p><p>Im Laufe des Tages schnorcheln Sie im Meer, besuchen einen versteckten, kleinen Strand und fahren mit dem Boot auf eine Insel. Dort entspannen Sie am Strand und genießen ein Mittagessen mit frischen tropischen Früchten.</p><p>Die Strecke ist auch für Anfänger machbar, denn das Wasser in den Mangroven ist meist ruhig. Wir stimmen Tempo und Länge der Paddelstrecken auf Ihre Gruppe ab. Gezeiten und Wetter bestimmen die Reihenfolge – Ihr Guide plant vor Ort die beste Route.</p>',
                'highlights' => "Kajakfahren durch Mangrovenwälder\nSchnorcheln im klaren Meer\nVersteckter, kleiner Strand\nBootsfahrt zu einer Insel\nLunch auf der Insel mit tropischen Früchten\nAbholung im Hotel",
                'included' => "Abholung und Rückfahrt im Hotel\nKajaks mit Paddeln und Schwimmwesten\nSchnorchelausrüstung\nBootsfahrt zur Insel\nLunch auf der Insel\nFrische tropische Früchte\nTrinkwasser\nBegleitung durch Guide",
                'excluded' => "Zusätzliche Getränke\nTrinkgelder und persönliche Ausgaben\nFoto- und Videoaufnahmen mit eigener Ausrüstung (auf eigene Gefahr)",
                'practical' => '<ul>'.$sun.'<li>Schnell trocknende Kleidung, Wasserschuhe und ein Hut sind ideal.</li><li>Kamera und Handy in einer wasserdichten Hülle mitnehmen.</li><li>Kajakfahren ist mit etwas Grundfitness gut machbar; auch Anfänger sind willkommen.</li>'.$sea.'</ul>',
                'itinerary' => [
                    ['Abholung vom Hotel', 'Wir holen Sie nach Absprache im Hotel ab und fahren zur Südwestküste nach Unguja Ukuu.'],
                    ['Kajak durch die Mangroven', 'Nach einer kurzen Einweisung paddeln Sie durch die Mangroven. Ihr Guide zeigt Ihnen Pflanzen, Vögel und besondere Stellen.'],
                    ['Schnorcheln', 'Im klaren Meer schnorcheln Sie zwischen Korallen und Fischen.'],
                    ['Versteckter Strand', 'Wir halten an einem kleinen, geschützten Strand – ideal zum Baden und für Fotos.'],
                    ['Bootsfahrt zur Insel und Lunch', 'Mit dem Boot geht es auf eine Insel. Dort entspannen Sie am Strand und genießen ein Mittagessen mit frischen tropischen Früchten.'],
                    ['Rückfahrt', 'Am Nachmittag fahren wir zurück ans Festland und anschließend zu Ihrem Hotel.'],
                ],
                'faqs' => [
                    ['Brauche ich Kajak-Erfahrung?', 'Nein. Das Wasser in den Mangroven ist meist ruhig. Ihr Guide erklärt alles vorab und begleitet Sie die ganze Zeit.'],
                    ['Wie fit muss ich sein?', 'Eine durchschnittliche Fitness reicht aus. Wir paddeln in Ihrem Tempo und machen Pausen.'],
                    ['Kann ich zu zweit in einem Kajak sitzen?', 'Ja, Doppelkajaks sind möglich. Sagen Sie uns bei der Anfrage Bescheid.'],
                    ['Was passiert bei schlechtem Wetter?', 'Bei zu starkem Wind oder Regen planen wir den Ablauf um oder schlagen einen anderen Tag vor.'],
                ],
                'seo' => ['Kajak-Tour Sansibar – Mangroven, Schnorcheln & Insel-Lunch', 'Ganztägige Kajak-Tour an der Südwestküste Sansibars: Mangroven, Schnorcheln, versteckter Strand und Lunch auf einer Insel.'],
                'max' => 10,
            ],
            // 10 -----------------------------------------------------------------------------------------------------
            [
                'title' => 'Private Spirituelle Tour: Pete, Kuumbi-Höhle & Mkuza Cave', 'cat' => 'spirituelle-reisen', 'dest' => 'Jambiani', 'img' => $s.'spiritual.jpg',
                'gallery' => [], 'featured' => 0, 'duration' => 'Ca. 8,5 Stunden',
                'summary' => 'Eine private Reise zu den spirituellen Orten Sansibars: Pete Village, traditionelle Glaubenswelt, Meditation, die Kuumbi-Höhle in Jambiani, ein kleines Museum und Baden in der Mkuza Cave.',
                'description' => '<p>Diese private Tour zeigt Ihnen die spirituelle Seite Sansibars – abseits der bekannten Strände. Sie begegnen traditionellen Glaubensvorstellungen, hören Geschichten über besondere Orte der Insel und haben Zeit zur Ruhe und Besinnung.</p><p>Wir beginnen in Pete Village und lernen die lokale Kultur und traditionelle Überzeugungen kennen. Danach bleibt Raum für Meditation und spirituelle Aktivitäten. Anschließend besuchen wir die Kuumbi-Höhle in Jambiani: Ihr Guide erklärt Ihnen ihre Geschichte und die Menschen, die dort in früheren Zeiten Schutz suchten. Ein kleines lokales Museum vertieft diese Eindrücke.</p><p>Zum Mittag gibt es frische tropische Früchte. Am Ende des Tages schwimmen Sie in der Mkuza Cave, einer natürlichen Höhle mit klarem Wasser. Die Tour dauert etwa 8,5 Stunden und wird ausschließlich für Ihre Gruppe durchgeführt – in Ihrem Tempo.</p><p>Spirituelle Orte sind für die Menschen vor Ort oft heilig. Wir besuchen sie mit Respekt und bitten auch Sie, die Hinweise Ihres Guides zu beachten.</p>',
                'highlights' => "Pete Village und traditionelle Glaubenswelt\nMeditation und spirituelle Aktivitäten\nKuumbi-Höhle in Jambiani mit ihrer Geschichte\nBesuch eines kleinen lokalen Museums\nFrische tropische Früchte zum Mittag\nSchwimmen in der Mkuza Cave\nPrivate Tour mit Hotelabholung",
                'included' => "Hotelabholung und Rückfahrt\nPrivater Transport\nProfessioneller, ortskundiger Guide\nFrische tropische Früchte\nSnacks\nTrinkwasser",
                'excluded' => "Eintritte und Spenden vor Ort (falls nicht anders vereinbart)\nZusätzliche Getränke und Mahlzeiten\nTrinkgelder",
                'practical' => '<ul><li>Respektvolle Kleidung: Schultern und Knie bedeckt, besonders an heiligen Orten.</li><li>Badekleidung und Handtuch für die Mkuza Cave einpacken.</li><li>Bequeme Schuhe, die sich leicht ausziehen lassen.</li><li>Sonnenschutz, Kopfbedeckung und Wasser mitnehmen.</li><li>Beachten Sie die Regeln an den Stätten; Fotos nur dort, wo sie erlaubt sind.</li></ul>',
                'itinerary' => [
                    ['Abholung vom Hotel', 'Wir holen Sie nach Absprache im Hotel ab und fahren im Privatfahrzeug in den Süden und Südosten der Insel.'],
                    ['Pete Village', 'Sie lernen das Dorf kennen und erfahren mehr über Glaubensvorstellungen, Bräuche und Kultur der Gemeinschaft.'],
                    ['Meditation und Besinnung', 'Es bleibt Zeit zur Ruhe, für Meditation und spirituelle Aktivitäten in der Natur.'],
                    ['Kuumbi-Höhle (Jambiani)', 'Ihr Guide erklärt Ihnen die Geschichte der Höhle und ihrer frühen Bewohner.'],
                    ['Kleines lokales Museum', 'Ein kurzer Besuch vertieft das Wissen über Geschichte und Kultur der Region.'],
                    ['Tropische Früchte zum Mittag', 'Zur Mittagszeit stärken Sie sich mit frischen tropischen Früchten.'],
                    ['Mkuza Cave', 'Zum Abschluss schwimmen Sie im klaren Wasser der Mkuza Cave.'],
                    ['Rückfahrt', 'Wir bringen Sie zurück zu Ihrem Hotel.'],
                ],
                'faqs' => [
                    ['Muss ich religiös sein, um mitzukommen?', 'Nein. Die Tour richtet sich an alle, die Kultur, Geschichte und Natur schätzen – unabhängig vom Glauben.'],
                    ['Wie lange dauert die Tour?', 'Etwa 8,5 Stunden. Der genaue Ablauf lässt sich auf Ihr Tempo und Ihre Wünsche abstimmen.'],
                    ['Ist die Tour privat?', 'Ja. Sie sind nur mit Ihrer eigenen Gruppe unterwegs.'],
                    ['Gibt es Regeln an den heiligen Orten?', 'Ja, zum Beispiel bedeckte Kleidung und bestimmte Fotografierverbote. Ihr Guide informiert Sie vor jedem Besuch.'],
                ],
                'seo' => ['Spirituelle Tour Sansibar – Pete, Kuumbi-Höhle & Mkuza Cave', 'Private spirituelle Tour auf Sansibar: Pete Village, Meditation, Kuumbi-Höhle, Museum und Schwimmen in der Mkuza Cave – ca. 8,5 Stunden.'],
                'max' => 10,
            ],
        ];

        // Menai Bay destination (used by the Blue Safari) – created here to keep the list above short
        if (! DB::table('destinations')->where('slug', 'menai-bay')->exists()) {
            DB::table('destinations')->insert(['name' => 'Menai Bay', 'slug' => 'menai-bay', 'region' => 'zanzibar', 'summary' => 'Geschützte Meeresbucht an der Südwestküste Sansibars mit Sandbänken und Delfinen.', 'description' => '<p>Geschützte Meeresbucht an der Südwestküste Sansibars mit Sandbänken, flachem Wasser und lebendigen Riffen.</p>', 'image' => $s.'beach.jpg', 'is_published' => 1, 'sort_order' => 50, 'created_at' => $now, 'updated_at' => $now]);
        }

        foreach ($tours as $i => $tour) {
            $slug = slugify($tour['title']);
            if (DB::table('tours')->where('slug', $slug)->exists()) {
                continue;
            }
            $id = DB::table('tours')->insertGetId([
                'category_id' => $cat($tour['cat']), 'destination_id' => $dst($tour['dest']),
                'title' => $tour['title'], 'slug' => $slug, 'region' => 'zanzibar', 'tour_type' => 'excursion',
                'summary' => $tour['summary'], 'description' => $tour['description'], 'highlights' => $tour['highlights'], 'duration' => $tour['duration'],
                'departure_info' => 'Abholung im Hotel nach Absprache. Treffpunkt und genaue Startzeit bestätigen wir persönlich zusammen mit Ihrer Buchung.',
                'included' => $tour['included'], 'excluded' => $tour['excluded'], 'practical_info' => $tour['practical'],
                'pricing_mode' => 'on_request', 'tier_price_type' => 'per_person', 'price_notes' => $notes,
                'min_participants' => 1, 'max_participants' => $tour['max'],
                'status' => 'published', 'verified_at' => $now, 'checklist' => json_encode([]),
                'is_featured' => $tour['featured'], 'featured_order' => $tour['featured'] ? 10 + $i : 0, 'image' => $tour['img'],
                'seo_title' => $tour['seo'][0], 'seo_description' => $tour['seo'][1],
                'admin_notes' => 'Added from the owner\'s package list (ChatGPT draft, rewritten in German). Please check: duration, meeting point, what is included and the real prices. Where a generic scene image is used, replace it with a real photo in the Media library.',
                'sort_order' => 60 + $i, 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($tour['gallery'] as $g => [$path, $alt]) {
                DB::table('tour_images')->insert(['tour_id' => $id, 'path' => $path, 'alt' => $alt, 'sort_order' => $g, 'created_at' => $now, 'updated_at' => $now]);
            }
            foreach ($tour['itinerary'] as $n => [$title, $text]) {
                DB::table('tour_itinerary')->insert(['tour_id' => $id, 'day_number' => 1, 'title' => $title, 'description' => $text, 'sort_order' => $n, 'created_at' => $now, 'updated_at' => $now]);
            }
            foreach ($tour['faqs'] as $n => [$q, $a]) {
                DB::table('tour_faqs')->insert(['tour_id' => $id, 'question' => $q, 'answer' => $a, 'sort_order' => $n, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
    }
};
