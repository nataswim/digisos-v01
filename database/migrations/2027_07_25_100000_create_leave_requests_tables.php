<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Congés des salariés (formulaire « Demande de congé » du club) : le salarié demande dans son espace coach,
 * le président répond (approuvée / rejetée) depuis l'espace comité. Justificatifs sur le disque privé.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('leave_request_files');
        Schema::dropIfExists('leave_requests');

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('other_label', 150)->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedSmallInteger('days')->default(0);   // jours ouvrables (lundi → samedi, hors fériés), corrigeables par le président
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('en_attente');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_comment')->nullable();
            $table->timestamps();
            $table->index(['status', 'starts_on'], 'leave_status_start');
        });

        Schema::create('leave_request_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name', 200);
            $table->unsignedInteger('size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_request_files');
        Schema::dropIfExists('leave_requests');
    }
};
