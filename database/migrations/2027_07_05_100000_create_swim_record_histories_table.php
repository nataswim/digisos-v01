<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historique des records : chaque fois qu'un record est battu (temps plus rapide),
 * l'ancien record est conservé ici.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('swim_record_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('swim_record_id')->constrained('swim_records')->cascadeOnDelete();
            $table->unsignedInteger('time_cs');
            $table->text('swimmers')->nullable();
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->date('record_date')->nullable();
            $table->string('season', 9)->nullable();
            $table->string('location')->nullable();
            $table->unsignedInteger('beaten_by_cs');               // temps qui a battu ce record
            $table->foreignId('replaced_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('replaced_at');
            $table->index(['swim_record_id', 'replaced_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('swim_record_histories');
    }
};
