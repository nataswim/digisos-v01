<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notifications façon bidaya2025 (migration uniquement additive) :
 *  - push_subscriptions.user_id nullable : téléphones de visiteurs sans compte (infos du club seulement) ;
 *  - app_notifications : « Mes notifications » (cloche) de chaque compte ;
 *  - push_broadcasts.sent / failed : notifications reçues et échecs de chaque envoi à la main.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('push_subscriptions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
        });

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('push_broadcast_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('title', 80);
            $table->string('body', 240)->nullable();
            $table->string('url', 500)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('push_broadcasts', function (Blueprint $table) {
            $table->unsignedInteger('sent')->default(0)->after('devices');
            $table->unsignedInteger('failed')->default(0)->after('sent');
            $table->unsignedInteger('guests')->default(0)->after('failed');
        });
    }

    public function down(): void
    {
        Schema::table('push_broadcasts', function (Blueprint $table) {
            $table->dropColumn(['sent', 'failed', 'guests']);
        });
        Schema::dropIfExists('app_notifications');
        // Les téléphones sans compte sont retirés avant de rendre la colonne obligatoire
        \Illuminate\Support\Facades\DB::table('push_subscriptions')->whereNull('user_id')->delete();
        Schema::table('push_subscriptions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
