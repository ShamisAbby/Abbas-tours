<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pages')) {
            return;
        }
        // Replaces only the untouched placeholder version of the About page.
        DB::table('pages')->where('slug', 'ueber-uns')->where('content', 'like', '%PLATZHALTER%')->update(['content' => '<h2>Wer wir sind</h2><p>Abbas Private Guide Zanzibar plant und begleitet private Ausflüge auf Sansibar und Safaris in Tansania. Wir sind ein persönlicher, deutschsprachiger Reiseservice: Sie sprechen direkt mit uns, nicht mit einem Callcenter – von der ersten Anfrage bis zum letzten Tag Ihrer Reise.</p><h2>Was wir anbieten</h2><p>Private Ausflüge auf Sansibar – von der Stone-Town-Führung über Gewürzfarm und Strände bis zur Dhau-Fahrt –, Safaris in Tansania sowie kulturelle und spirituelle Reisen zu Moscheen, Kirchen und historischen Stätten. Alles wird nach Ihren Wünschen geplant, nicht nach einem Standardprogramm.</p><h2>So arbeiten wir</h2><ul><li><strong>Privat geführt:</strong> Sie sind nur mit Ihrer eigenen Gruppe unterwegs – ohne fremde Mitreisende.</li><li><strong>Individuell geplant:</strong> Route, Tempo und Reisezeit stimmen wir mit Ihnen ab.</li><li><strong>Transparent:</strong> Jede Anfrage ist kostenlos und unverbindlich. Den genauen Preis nennen wir Ihnen vor der Buchung, verbindlich wird sie erst mit unserer persönlichen Bestätigung.</li><li><strong>Mit Respekt:</strong> Wir erklären Kultur, Geschichte und Natur der Region und bitten unsere Gäste, Menschen, Glaubensstätten und Tiere respektvoll zu behandeln.</li></ul><h2>Ihre Reise anfragen</h2><p>Erzählen Sie uns, was Sie sich wünschen – wir melden uns persönlich bei Ihnen. Nutzen Sie dafür einfach die Buchungsanfrage oder die Kontaktseite.</p>']);
    }
};
