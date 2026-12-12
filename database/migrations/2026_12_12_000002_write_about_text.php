<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('home_sections')) {
            return;
        }
        // Only replaces the untouched placeholder text; anything the owner edited stays.
        DB::table('home_sections')->where('section_key', 'about')->where('body', 'like', '%PLATZHALTER%')->update(['body' => '<p>Abbas Private Guide Zanzibar plant und begleitet private Ausflüge auf Sansibar sowie Safaris in Tansania – persönlich, auf Deutsch und ohne Massenabfertigung.</p><p>Bei uns reisen Sie nur mit Ihrer Gruppe: Wir stimmen Route, Tempo und Reisezeit auf Ihre Wünsche ab, zeigen Ihnen bekannte Highlights ebenso wie ruhige Orte abseits der Touristenströme und erklären Kultur, Geschichte und Natur der Region. Auch spirituelle Reisen zu Moscheen, Kirchen und historischen Stätten gehören zu unserem Angebot.</p><p>Jede Anfrage ist kostenlos und unverbindlich – verbindlich wird eine Buchung erst, wenn wir sie persönlich bestätigen.</p>']);
    }
};
