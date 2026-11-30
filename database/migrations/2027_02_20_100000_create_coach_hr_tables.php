<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * RH coachs : heures et frais saisis par le coach lui-même (pas de lien avec le planning, pas de validation).
 * - coach_hr_coaches   : coachs suivis, choisis par l'admin ;
 * - coach_time_entries : heures (début, fin, moment de la journée, activité ; forfait horaire spécial
 *   pour les compétitions et les jours fériés, taux recopié sur la ligne) ;
 * - coach_expenses     : déplacements (km × taux du club), repas (forfait du club), hébergement (montant réel) ;
 * - coach_week_templates : semaine type du coach (période scolaire / vacances) ;
 * - committee_members.hr_access : membres du comité qui voient les heures des coachs.
 * Taux modifiables par l'admin (committee_settings : hr_km_rate, hr_meal_rate, hr_special_rate, en centimes).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coach_hr_coaches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('coach_time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->string('starts_at', 5);                 // HH:MM
            $table->string('ends_at', 5);
            $table->unsignedSmallInteger('minutes');
            $table->string('day_part', 12);                 // matin | apres-midi | soir
            $table->string('activity', 20);
            $table->string('period', 10);                   // scolaire | vacances (d'après la date)
            $table->boolean('is_holiday')->default(false);  // jour férié
            $table->unsignedInteger('special_rate_cents')->nullable(); // forfait horaire spécial (compétition, jour férié)
            $table->string('comment', 500)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'date']);
        });

        Schema::create('coach_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->string('reason', 200);                  // motif
            $table->string('route', 200)->nullable();       // trajet
            $table->decimal('km', 7, 1)->default(0);
            $table->unsignedInteger('km_rate_cents')->default(0);
            $table->unsignedSmallInteger('meals')->default(0);
            $table->unsignedInteger('meal_rate_cents')->default(0);
            $table->unsignedSmallInteger('nights')->default(0);
            $table->unsignedInteger('lodging_cents')->default(0);
            $table->string('comment', 500)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'date']);
        });

        Schema::create('coach_week_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('period', 10);                   // scolaire | vacances
            $table->unsignedTinyInteger('day_of_week');     // 1 = lundi … 7 = dimanche
            $table->string('starts_at', 5);
            $table->string('ends_at', 5);
            $table->string('activity', 20);
            $table->string('comment', 255)->nullable();
            $table->timestamps();
        });

        Schema::table('committee_members', function (Blueprint $table) {
            $table->boolean('hr_access')->default(false)->after('function');
        });

        $now = now();
        foreach (['hr_km_rate' => 35, 'hr_meal_rate' => 1500, 'hr_special_rate' => 0] as $key => $cents) {
            DB::table('committee_settings')->insertOrIgnore(['key' => $key, 'value' => (string) $cents, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::table('committee_members', fn (Blueprint $table) => $table->dropColumn('hr_access'));
        DB::table('committee_settings')->whereIn('key', ['hr_km_rate', 'hr_meal_rate', 'hr_special_rate'])->delete();
        Schema::dropIfExists('coach_week_templates');
        Schema::dropIfExists('coach_expenses');
        Schema::dropIfExists('coach_time_entries');
        Schema::dropIfExists('coach_hr_coaches');
    }
};
