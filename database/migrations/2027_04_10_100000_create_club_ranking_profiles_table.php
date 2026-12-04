<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ranking du club → fiche publique d'un nageur : photo et lien « En savoir plus » ajoutés par l'admin.
 * Un nageur = nom + prénom + année de naissance (clé sans accents ni casse, comme l'import extraNat).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('club_ranking_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('swimmer_key', 220)->unique();
            $table->string('last_name', 100);
            $table->string('first_name', 100);
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('link_url', 500)->nullable();
            $table->string('link_label', 60)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('club_ranking_profiles');
    }
};
