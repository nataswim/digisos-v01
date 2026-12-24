<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jours d'entraînement de chaque nageur : créneaux habituels choisis parmi ceux de ses groupes,
 * séparément pour la période scolaire et les vacances. Période non réglée = tous les créneaux (comme avant).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('planning_swimmer_slots');
        Schema::create('planning_swimmer_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planning_swimmer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('planning_slot_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['planning_swimmer_id', 'planning_slot_id'], 'swimmer_slot_unique');
        });

        Schema::table('planning_swimmers', function (Blueprint $table) {
            if (! Schema::hasColumn('planning_swimmers', 'days_scolaire_set_at')) {
                $table->timestamp('days_scolaire_set_at')->nullable();
                $table->timestamp('days_vacances_set_at')->nullable();
                $table->foreignId('days_updated_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('planning_swimmers', function (Blueprint $table) {
            if (Schema::hasColumn('planning_swimmers', 'days_scolaire_set_at')) {
                $table->dropConstrainedForeignId('days_updated_by');
                $table->dropColumn(['days_scolaire_set_at', 'days_vacances_set_at']);
            }
        });
        Schema::dropIfExists('planning_swimmer_slots');
    }
};
