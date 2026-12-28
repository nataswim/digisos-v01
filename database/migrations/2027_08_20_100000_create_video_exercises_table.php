<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bibliothèque vidéos d'exercices : fiches importées depuis storage/app/public/videos-exercices
 * (un .mp4, un .svg des muscles et un .txt par exercice, rangés par matériel).
 * Un exercice de la bibliothèque des séances peut être lié à une vidéo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_exercises', function (Blueprint $table) {
            $table->id();
            $table->string('folder', 50);                 // dossier d'origine = matériel (barbell, bodyweight…)
            $table->string('slug')->unique();
            $table->string('title_en');
            $table->string('title');                      // titre français
            $table->string('muscle_type', 10)->nullable(); // worked | stretched
            $table->json('muscles')->nullable();          // [{name_en, name, score}]
            $table->json('sections')->nullable();         // [{heading, items[]}] en français
            $table->string('video_path')->nullable();     // relatif au disque public
            $table->string('image_path')->nullable();
            $table->string('text_path');
            $table->boolean('is_active')->default(true);
            $table->boolean('for_swimmers')->default(false);   // sélection « Spécial nageurs »
            $table->timestamps();
            $table->unique(['folder', 'title_en']);
            $table->index('folder');
        });

        Schema::table('training_exercises', function (Blueprint $table) {
            $table->foreignId('video_exercise_id')->nullable()->after('video_url')->constrained('video_exercises')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('training_exercises', function (Blueprint $table) {
            $table->dropConstrainedForeignId('video_exercise_id');
        });
        Schema::dropIfExists('video_exercises');
    }
};
