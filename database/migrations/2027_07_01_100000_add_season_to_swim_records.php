<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Records du club : saison du record (« 2014-2015 ») quand la date exacte n'est pas connue
 * (archives du club). Les catégories d'âge 7–11 et 19–21+ tiennent dans la colonne existante.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('swim_records', function (Blueprint $table) {
            $table->string('season', 9)->nullable()->after('record_date');
        });
    }

    public function down(): void
    {
        Schema::table('swim_records', function (Blueprint $table) {
            $table->dropColumn('season');
        });
    }
};
