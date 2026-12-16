<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Frais des coachs :
 *  - saisie simplifiée : km aller + aller-retour (km = aller × 2), compétition du calendrier liée ;
 *  - suivi du remboursement par l'admin (« Remboursé le »), visible par le comité directeur.
 * Rejouable : n'ajoute que les colonnes absentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coach_expenses', function (Blueprint $table) {
            if (! Schema::hasColumn('coach_expenses', 'km_one_way')) {
                $table->decimal('km_one_way', 7, 1)->nullable();
            }
            if (! Schema::hasColumn('coach_expenses', 'round_trip')) {
                $table->boolean('round_trip')->default(false);
            }
            if (! Schema::hasColumn('coach_expenses', 'competition_id')) {
                $table->foreignId('competition_id')->nullable()->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('coach_expenses', 'reimbursed_on')) {
                $table->date('reimbursed_on')->nullable()->index();
            }
            if (! Schema::hasColumn('coach_expenses', 'reimbursed_by')) {
                $table->foreignId('reimbursed_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('coach_expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reimbursed_by');
            $table->dropConstrainedForeignId('competition_id');
            $table->dropColumn(['km_one_way', 'round_trip', 'reimbursed_on']);
        });
    }
};
