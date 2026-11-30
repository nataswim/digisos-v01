<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Espace comité directeur (lot 3) : documents privés du comité, échéancier administratif,
 * préparation de l'assemblée générale, fil de discussion.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_documents', function (Blueprint $table) {
            $table->id();
            $table->string('folder', 80)->default('Divers');
            $table->string('title', 200);
            $table->string('path', 255);                 // disque « local » (storage/app/private), jamais public
            $table->string('original_name', 255);
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('folder');
        });

        Schema::create('committee_deadlines', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->date('due_on');
            $table->text('details')->nullable();
            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('remind_days')->default(15);
            $table->timestamp('done_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('due_on');
        });

        Schema::create('committee_ag_reports', function (Blueprint $table) {
            $table->id();
            $table->string('season', 9)->unique();
            $table->date('ag_date')->nullable();
            $table->longText('moral')->nullable();        // rapport moral
            $table->longText('activity')->nullable();     // compléments au rapport d'activité
            $table->longText('perspectives')->nullable();
            $table->json('resolutions')->nullable();      // [{title, for, against, abstain, result}]
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('committee_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_posts');
        Schema::dropIfExists('committee_ag_reports');
        Schema::dropIfExists('committee_deadlines');
        Schema::dropIfExists('committee_documents');
    }
};
