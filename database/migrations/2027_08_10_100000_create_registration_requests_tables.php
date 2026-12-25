<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dossier d'inscription en ligne (nouveaux adhérents et renouvellements).
 * La famille remplit le dossier pas à pas, puis imprime le PDF, le signe à la main et le dépose au club.
 * Données de santé : seul le résultat du questionnaire est gardé ; la fiche sanitaire n'est jamais enregistrée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('registration_files');
        Schema::dropIfExists('registration_swimmers');
        Schema::dropIfExists('registration_requests');

        Schema::create('registration_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('token', 64)->unique();
            $table->string('season', 9);
            $table->string('status', 20)->default('brouillon');
            $table->string('contact_email')->nullable();
            $table->json('household')->nullable();
            $table->json('authorizations')->nullable();
            $table->json('payment')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('paper_received_at')->nullable();
            $table->timestamp('imported_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['season', 'status'], 'registration_season_status');
        });

        Schema::create('registration_swimmers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_request_id')->constrained()->cascadeOnDelete();
            $table->string('last_name', 100);
            $table->string('first_name', 100);
            $table->string('birth_name', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('birth_place', 120)->nullable();
            $table->string('sex', 1)->nullable();
            $table->string('nationality', 60)->nullable();
            $table->string('situation', 20)->default('nouveau');
            $table->string('practice', 20)->nullable();          // loisir, competition
            $table->foreignId('member_category_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('price_cents')->default(0);
            $table->unsignedInteger('discount_cents')->default(0);
            $table->string('group_wish', 120)->nullable();
            $table->boolean('image_rights')->nullable();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('membership_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('registration_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('registration_swimmer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('kind', 20);                          // photo, virement, pass_sport, autre
            $table->string('path');
            $table->string('original_name', 200);
            $table->unsignedInteger('size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_files');
        Schema::dropIfExists('registration_swimmers');
        Schema::dropIfExists('registration_requests');
    }
};
