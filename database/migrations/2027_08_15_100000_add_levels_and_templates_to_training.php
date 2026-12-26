<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Séances :
 *  - exercices : niveau (1 à 5) et matériel nécessaire ;
 *  - liste modifiable « Matériel des exercices (PPG / maison) » ;
 *  - modèles de séances réutilisables (sans date ni nageurs).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_exercises', function (Blueprint $table) {
            $table->unsignedTinyInteger('level')->nullable()->after('category');   // 1 (facile) à 5 (difficile)
            $table->json('equipment')->nullable()->after('level');                   // matériel nécessaire
        });

        if (! DB::table('training_lists')->where('list', 'exercise_equipment')->exists()) {
            $now = now();
            foreach (['Sans matériel', 'Tapis', 'Élastique', 'Haltères', 'Médecine-ball', 'Kettlebell', 'Swiss ball', 'Corde à sauter', 'Banc', 'Step', 'Chaise', 'Barre de traction'] as $i => $label) {
                DB::table('training_lists')->insert(['list' => 'exercise_equipment', 'label' => $label, 'sort_order' => $i, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        Schema::create('training_templates', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('title');
            $table->string('objective')->nullable();
            $table->json('equipment')->nullable();
            $table->text('instructions')->nullable();
            $table->unsignedTinyInteger('rounds')->default(1);
            $table->json('content')->nullable();
            $table->unsignedInteger('total_duration')->nullable();
            $table->unsignedInteger('total_distance')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_templates');
        DB::table('training_lists')->where('list', 'exercise_equipment')->delete();
        Schema::table('training_exercises', function (Blueprint $table) {
            $table->dropColumn(['level', 'equipment']);
        });
    }
};
