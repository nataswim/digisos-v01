<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Frais et bilan d'une compétition (saisis par l'admin, lus par le comité directeur) :
 *  - tarif par épreuve individuelle et tarif par équipe de relais (0 par défaut, à saisir pour chaque compétition) ;
 *  - notes du bilan, montant réellement facturé par l'organisateur et date de paiement ;
 *  - competition_relay_teams : nombre d'équipes engagées par relais du programme (frais des relais à part).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Rejouable : un premier essai interrompu (nom d'index trop long pour MySQL) a pu ajouter une partie des colonnes
        Schema::table('competitions', function (Blueprint $table) {
            foreach ([
                'fee_event_cents' => fn () => $table->unsignedInteger('fee_event_cents')->default(0),
                'fee_relay_cents' => fn () => $table->unsignedInteger('fee_relay_cents')->default(0),
                'report_notes' => fn () => $table->text('report_notes')->nullable(),
                'invoiced_cents' => fn () => $table->unsignedInteger('invoiced_cents')->nullable(),
                'fees_paid_on' => fn () => $table->date('fees_paid_on')->nullable(),
            ] as $column => $add) {
                if (! Schema::hasColumn('competitions', $column)) {
                    $add();
                }
            }
        });

        // Table encore vide si elle existe déjà (créée sans son index lors du premier essai)
        Schema::dropIfExists('competition_relay_teams');
        Schema::create('competition_relay_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('swim_event_id')->constrained()->cascadeOnDelete();
            $table->string('gender', 1);
            $table->unsignedTinyInteger('teams')->default(0);
            $table->timestamps();
            // Nom court : MySQL limite les noms d'index à 64 caractères
            $table->unique(['competition_id', 'swim_event_id', 'gender'], 'comp_relay_teams_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_relay_teams');
        Schema::table('competitions', function (Blueprint $table) {
            $table->dropColumn(['fee_event_cents', 'fee_relay_cents', 'report_notes', 'invoiced_cents', 'fees_paid_on']);
        });
    }
};
