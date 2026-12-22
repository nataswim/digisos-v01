<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Trésorerie du comité directeur :
 *  - recettes (attendue → encaissée, ou annulée), catégories et objectifs par saison ;
 *  - devis (à décider → accepté / refusé ; expiré après la date de validité), regroupés par besoin,
 *    transformables en dépense ;
 *  - justificatifs PDF privés et journal communs aux recettes et aux devis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipt_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('color', 7)->default('#157a5a');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();                              // date prévue ou date de la recette
            $table->string('label', 200);
            $table->string('payer', 120)->nullable();
            $table->unsignedInteger('amount_cents');
            $table->foreignId('receipt_category_id')->constrained()->restrictOnDelete();
            $table->string('payment_method', 20)->nullable();
            $table->foreignId('competition_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('committee_project_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('status', 12)->default('attendue')->index();
            $table->date('cashed_on')->nullable();
            $table->foreignId('cashed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('receipt_targets', function (Blueprint $table) {
            $table->id();
            $table->string('season', 9);
            $table->foreignId('receipt_category_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_cents')->default(0);
            $table->timestamps();
            $table->unique(['season', 'receipt_category_id']);
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();                              // reçu le
            $table->string('label', 200);
            $table->string('supplier', 120);
            $table->string('need', 120)->nullable()->index();           // besoin commun pour comparer plusieurs devis
            $table->unsignedInteger('amount_cents');
            $table->foreignId('spending_category_id')->constrained()->restrictOnDelete();
            $table->date('valid_until')->nullable();
            $table->foreignId('competition_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('committee_project_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('status', 12)->default('a_decider')->index();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('refusal_reason', 300)->nullable();
            $table->foreignId('spending_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('treasury_files', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type', 10);                         // receipt | quote
            $table->unsignedBigInteger('subject_id');
            $table->string('path');
            $table->string('original_name', 200);
            $table->unsignedInteger('size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('treasury_logs', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type', 10);
            $table->unsignedBigInteger('subject_id')->nullable();       // garde l'historique d'un élément supprimé
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 30);
            $table->string('details', 500)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['subject_type', 'subject_id']);
        });

        $now = now();
        foreach ([
            ['Subventions', '#0d47a1'], ['Partenariats / sponsors', '#7b1fa2'], ['Manifestations (buvette, loto…)', '#d63384'],
            ['Compétitions organisées', '#157a5a'], ['Stages', '#b84d0e'], ['Boutique', '#2f80b8'], ['Dons', '#c27a00'], ['Autres', '#868e96'],
        ] as $i => [$name, $color]) {
            DB::table('receipt_categories')->insert(['name' => $name, 'color' => $color, 'sort_order' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_logs');
        Schema::dropIfExists('treasury_files');
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('receipt_targets');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('receipt_categories');
    }
};
