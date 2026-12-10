<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catégorie de compétition : Club (par défaut, page /competitions), Extra, Spéciale, Découverte, Animation
 * (pages /competitions/categorie/{categorie}). Les compétitions existantes passent en « Club ».
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->string('category', 20)->default('club')->after('kind')->index();
        });
    }

    public function down(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });
    }
};
