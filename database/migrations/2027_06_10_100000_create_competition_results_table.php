<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Résultats du club à une compétition (import liveFFN par copier-coller ou depuis le lien).
 * Relançable : chaque étape vérifie si elle est déjà faite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            if (! Schema::hasColumn('competitions', 'results_url')) {
                $table->string('results_url', 500)->nullable();
            }
            if (! Schema::hasColumn('competitions', 'results_imported_at')) {
                $table->timestamp('results_imported_at')->nullable();
            }
        });

        if (! Schema::hasTable('competition_results')) {
            Schema::create('competition_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
                $table->foreignId('planning_swimmer_id')->nullable()->constrained()->nullOnDelete();
                $table->string('swimmer_name', 120)->nullable();       // « NOM Prénom » tel que sur liveFFN (vide : relais du club)
                $table->string('last_name', 80)->nullable();
                $table->string('first_name', 80)->nullable();
                $table->unsignedSmallInteger('birth_year')->nullable();
                $table->string('event_label', 150);                    // « 50 Papillon Messieurs Séries »
                $table->string('event', 20)->nullable();               // code du module Performances : « 50 Pap »
                $table->string('round', 20)->default('serie');
                $table->unsignedSmallInteger('place')->nullable();
                $table->unsignedInteger('time_cs')->nullable();
                $table->string('status', 5)->default('valid');         // valid, dsq, dnf, dns
                $table->unsignedSmallInteger('points')->nullable();
                $table->boolean('is_relay')->default(false);
                $table->string('relay_leg', 40)->nullable();           // « 1er relayeur »
                $table->string('event_url', 500)->nullable();
                $table->foreignId('swim_performance_id')->nullable()->constrained()->nullOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
                $table->index(['competition_id', 'sort_order'], 'comp_results_order_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_results');
        Schema::table('competitions', function (Blueprint $table) {
            foreach (['results_url', 'results_imported_at'] as $col) {
                if (Schema::hasColumn('competitions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
