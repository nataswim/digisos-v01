<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dépenses du club (comité directeur) : types et catégories (modifiables par l'admin), dépenses avec statut
 * (à valider → validée → payée, ou refusée), justificatifs PDF privés, journal, budget par catégorie et par saison.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spending_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('spending_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('color', 7)->default('#2f80b8');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('spendings', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->string('label', 200);
            $table->string('supplier', 120)->nullable();
            $table->unsignedInteger('amount_cents');
            $table->foreignId('spending_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('spending_category_id')->constrained()->restrictOnDelete();
            $table->string('payment_method', 20)->nullable();
            $table->foreignId('competition_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('committee_project_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('status', 12)->default('a_valider')->index();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->string('refusal_reason', 300)->nullable();
            $table->date('paid_on')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('spending_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spending_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name', 200);
            $table->unsignedInteger('size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('spending_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('spending_id')->nullable()->index();   // garde l'historique d'une dépense supprimée
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 30);
            $table->string('details', 500)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('spending_budgets', function (Blueprint $table) {
            $table->id();
            $table->string('season', 9);
            $table->foreignId('spending_category_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_cents')->default(0);
            $table->timestamps();
            $table->unique(['season', 'spending_category_id']);
        });

        $now = now();
        foreach (['Facture fournisseur', 'Achat (magasin, en ligne)', 'Note de frais', 'Abonnement', 'Location', 'Cotisation / engagement', 'Autre'] as $i => $name) {
            DB::table('spending_types')->insert(['name' => $name, 'sort_order' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
        foreach ([
            ['Matériel sportif', '#0d47a1'], ['Équipements / textile', '#7b1fa2'], ['Engagements et licences', '#157a5a'], ['Déplacements', '#b84d0e'],
            ['Événements et fêtes', '#d63384'], ['Communication', '#2f80b8'], ['Formation', '#6f42c1'], ['Administratif et banque', '#495057'], ['Autre', '#868e96'],
        ] as $i => [$name, $color]) {
            DB::table('spending_categories')->insert(['name' => $name, 'color' => $color, 'sort_order' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('spending_budgets');
        Schema::dropIfExists('spending_logs');
        Schema::dropIfExists('spending_files');
        Schema::dropIfExists('spendings');
        Schema::dropIfExists('spending_categories');
        Schema::dropIfExists('spending_types');
    }
};
