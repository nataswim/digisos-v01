<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Présences annoncées par les familles (« Je viens / je ne viens pas ») pour un créneau du Planning à une date.
 * Sans réponse, le nageur est attendu (présent par défaut). L'appel du coach (presence_records) reste la référence.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presence_intents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planning_slot_id')->constrained('planning_slots')->cascadeOnDelete();
            $table->date('date');
            $table->foreignId('planning_swimmer_id')->constrained('planning_swimmers')->cascadeOnDelete();
            $table->string('status', 10);                 // present | absent
            $table->string('reason', 20)->nullable();     // malade | blessure | scolaire | familial | autre
            $table->string('comment', 255)->nullable();
            $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['planning_slot_id', 'date', 'planning_swimmer_id'], 'presence_intents_unique');
            $table->index(['date', 'planning_slot_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presence_intents');
    }
};
