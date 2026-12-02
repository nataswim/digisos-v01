<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** RH coachs → déplacements et frais : « autres frais » au montant réel (péage, parking, inscription…). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coach_expenses', function (Blueprint $table) {
            $table->string('other_label', 120)->nullable()->after('lodging_cents');
            $table->unsignedInteger('other_cents')->default(0)->after('other_label');
        });
    }

    public function down(): void
    {
        Schema::table('coach_expenses', function (Blueprint $table) {
            $table->dropColumn(['other_label', 'other_cents']);
        });
    }
};
