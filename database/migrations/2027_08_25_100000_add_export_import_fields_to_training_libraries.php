<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Export / import des bibliothèques :
 *  - exercices : référence stable (uuid) pour réimporter un CSV, y compris sur un autre site ;
 *  - vidéos : lien externe (vidéo, schéma) pour les vidéos créées par import, fiche texte facultative,
 *    « textes modifiés » pour que l'import des fichiers (.txt) n'écrase pas les corrections.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_exercises', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->after('id');
        });
        foreach (DB::table('training_exercises')->whereNull('uuid')->pluck('id') as $id) {
            DB::table('training_exercises')->where('id', $id)->update(['uuid' => (string) Str::uuid()]);
        }
        Schema::table('training_exercises', function (Blueprint $table) {
            $table->unique('uuid');
        });

        Schema::table('video_exercises', function (Blueprint $table) {
            $table->string('external_video', 500)->nullable()->after('video_path');
            $table->string('external_image', 500)->nullable()->after('image_path');
            $table->boolean('customized')->default(false)->after('for_swimmers');
            $table->string('text_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('video_exercises', function (Blueprint $table) {
            $table->dropColumn(['external_video', 'external_image', 'customized']);
        });
        Schema::table('training_exercises', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
            $table->dropColumn('uuid');
        });
    }
};
