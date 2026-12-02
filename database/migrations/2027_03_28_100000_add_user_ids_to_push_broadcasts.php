<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Envoi d'une notification à des comptes choisis dans une liste : on garde la liste dans l'historique. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('push_broadcasts', function (Blueprint $table) {
            $table->json('user_ids')->nullable()->after('group_ids');
        });
    }

    public function down(): void
    {
        Schema::table('push_broadcasts', function (Blueprint $table) {
            $table->dropColumn('user_ids');
        });
    }
};
