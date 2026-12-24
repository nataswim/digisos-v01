<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ranking du club alimenté aussi par les performances du site (import extraNat des performances, saisie des coachs) :
 * source = ffn (import du ranking extraNat) ou performances ; is_shadowed = ligne extraNat battue par une performance plus rapide.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('club_rankings', function (Blueprint $table) {
            if (! Schema::hasColumn('club_rankings', 'source')) {
                $table->string('source', 20)->default('ffn');
                $table->unsignedBigInteger('swim_performance_id')->nullable();
                $table->boolean('is_shadowed')->default(false);
                $table->index(['source', 'season'], 'club_rankings_source_season');
            }
        });
    }

    public function down(): void
    {
        Schema::table('club_rankings', function (Blueprint $table) {
            if (Schema::hasColumn('club_rankings', 'source')) {
                $table->dropIndex('club_rankings_source_season');
                $table->dropColumn(['source', 'swim_performance_id', 'is_shadowed']);
            }
        });
    }
};
