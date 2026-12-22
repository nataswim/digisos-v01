<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * « Séance faite ✓ » : un compte rattaché au nageur (parent ou nageur) indique qu'une séance publiée a été faite,
 * avec un ressenti (1 à 4) et un commentaire facultatif. Le coach voit le suivi sur la séance.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Un premier essai sur MySQL a pu créer la table puis échouer sur l'index (nom trop long) : on repart de zéro
        Schema::dropIfExists('training_completions');

        Schema::create('training_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('planning_swimmer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('feeling')->nullable();       // 4 très bien · 3 bien · 2 moyen · 1 difficile
            $table->string('comment', 500)->nullable();
            $table->timestamp('done_at');
            $table->timestamps();
            $table->unique(['training_session_id', 'planning_swimmer_id'], 'training_completion_unique'); // nom court (MySQL : 64 caractères max)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_completions');
    }
};
