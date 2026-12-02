<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RH coachs : forfaits d'heures (compétition, réunion, formation, stage, mission).
 * L'admin prépare la liste ; le coach en choisit un pour un jour, ou saisit un forfait libre (« Autre »).
 * Un forfait compte seulement des heures, sans heure de début ni de fin et sans montant.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coach_hr_packages', function (Blueprint $table) {
            $table->id();
            $table->string('activity', 20);
            $table->string('label', 80);
            $table->unsignedInteger('minutes');
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('coach_time_entries', function (Blueprint $table) {
            $table->string('starts_at', 5)->nullable()->change();
            $table->string('ends_at', 5)->nullable()->change();
            $table->string('day_part', 12)->nullable()->change();
            $table->foreignId('coach_hr_package_id')->nullable()->after('activity')->constrained('coach_hr_packages')->nullOnDelete();
            $table->string('package_label', 80)->nullable()->after('coach_hr_package_id');
        });
    }

    public function down(): void
    {
        Schema::table('coach_time_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coach_hr_package_id');
            $table->dropColumn('package_label');
        });
        Schema::dropIfExists('coach_hr_packages');
    }
};
