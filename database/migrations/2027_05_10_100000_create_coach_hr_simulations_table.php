<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Simulations de saison des heures d'un coach (créées par l'admin, consultées par le comité « Accès RH ») :
 * dates, vacances scolaires, planning hebdo scolaire et vacances, dates précises (compétitions…),
 * semaines supprimées ou corrigées. Jamais mélangées aux heures réellement saisies.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coach_hr_simulations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();   // coach simulé
            $table->string('title', 120);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->json('vacations')->nullable();   // [{name, from, to}]
            $table->json('slots')->nullable();       // [{period, day, start, end, activity, comment}]
            $table->json('events')->nullable();      // [{date, label, start, end, minutes, activity}]
            $table->json('weeks')->nullable();       // {"AAAA-MM-JJ" (lundi): {excluded, minutes, note}}
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coach_hr_simulations');
    }
};
