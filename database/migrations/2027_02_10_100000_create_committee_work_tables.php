<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Espace comité directeur — travail du comité (lot 1) :
 * réunions (ordre du jour, présences et pouvoirs, compte rendu), décisions, votes en ligne nominatifs, suivi des actions.
 * Tous les membres du comité peuvent tout faire ; pas d'e-mail (affichage dans l'espace).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_meetings', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->dateTime('starts_at');
            $table->string('location', 150)->nullable();
            $table->string('visio_url', 255)->nullable();
            $table->string('status', 12)->default('planned');      // planned | held | cancelled
            $table->longText('minutes')->nullable();                // compte rendu
            $table->string('minutes_status', 12)->default('draft'); // draft | validated
            $table->timestamp('minutes_validated_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('starts_at');
        });

        Schema::create('committee_agenda_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('committee_meeting_id')->constrained('committee_meetings')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('details')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('committee_meeting_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('committee_meeting_id')->constrained('committee_meetings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 10);                           // present | absent | excuse
            $table->foreignId('proxy_user_id')->nullable()->constrained('users')->nullOnDelete(); // pouvoir donné à
            $table->timestamps();
            $table->unique(['committee_meeting_id', 'user_id'], 'committee_meeting_att_unique');
        });

        Schema::create('committee_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('committee_meeting_id')->nullable()->constrained('committee_meetings')->nullOnDelete();
            $table->date('decided_on');
            $table->string('title', 200);
            $table->text('details')->nullable();
            $table->unsignedSmallInteger('votes_for')->nullable();
            $table->unsignedSmallInteger('votes_against')->nullable();
            $table->unsignedSmallInteger('votes_abstain')->nullable();
            $table->string('result', 12)->default('adopted');       // adopted | rejected | info
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('decided_on');
        });

        Schema::create('committee_polls', function (Blueprint $table) {
            $table->id();
            $table->string('question', 255);
            $table->text('details')->nullable();
            $table->json('options');
            $table->dateTime('closes_at');
            $table->foreignId('committee_decision_id')->nullable()->constrained('committee_decisions')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('committee_poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('committee_poll_id')->constrained('committee_polls')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('option');
            $table->timestamps();
            $table->unique(['committee_poll_id', 'user_id']);
        });

        Schema::create('committee_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('details')->nullable();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_on')->nullable();
            $table->string('status', 10)->default('todo');          // todo | doing | done
            $table->foreignId('committee_meeting_id')->nullable()->constrained('committee_meetings')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_tasks');
        Schema::dropIfExists('committee_poll_votes');
        Schema::dropIfExists('committee_polls');
        Schema::dropIfExists('committee_decisions');
        Schema::dropIfExists('committee_meeting_attendances');
        Schema::dropIfExists('committee_agenda_items');
        Schema::dropIfExists('committee_meetings');
    }
};
