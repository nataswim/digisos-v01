<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ranking du club : classements par saison importés d'extraNat (« Ranking d'un club »).
 * Une ligne = un nageur classé dans une épreuve, pour une saison, un sexe et un bassin.
 * Les points FFN ne sont pas conservés (choix du club).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('club_rankings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('season');            // année de fin : 2013 = saison 2012-2013
            $table->char('sex', 1);                            // F | M
            $table->unsignedTinyInteger('pool');               // 25 | 50
            $table->string('event', 20);                       // « 50 NL », « 200 4N »… (SwimRecord::EVENTS)
            $table->unsignedSmallInteger('rank');
            $table->string('last_name', 100);
            $table->string('first_name', 100);
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->unsignedInteger('time_cs');                // centièmes
            $table->string('location', 100)->nullable();
            $table->date('swum_on')->nullable();
            $table->foreignId('planning_swimmer_id')->nullable()->constrained('planning_swimmers')->nullOnDelete();
            $table->boolean('is_hidden')->default(false);      // nageur masqué à la demande (RGPD)
            $table->timestamps();

            $table->index(['season', 'sex', 'pool', 'event']);
            $table->index(['last_name', 'first_name', 'birth_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('club_rankings');
    }
};
