<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * « Où nager » : clubs de natation locaux (nom + site internet) et lieux « à la une » choisis par l'admin.
 * Relançable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('swim_spots', function (Blueprint $table) {
            if (! Schema::hasColumn('swim_spots', 'clubs')) {
                $table->json('clubs')->nullable();
            }
            if (! Schema::hasColumn('swim_spots', 'is_featured')) {
                $table->boolean('is_featured')->default(false);
            }
            if (! Schema::hasColumn('swim_spots', 'featured_order')) {
                $table->unsignedSmallInteger('featured_order')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('swim_spots', function (Blueprint $table) {
            foreach (['clubs', 'is_featured', 'featured_order'] as $col) {
                if (Schema::hasColumn('swim_spots', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
