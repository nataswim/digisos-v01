<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Espace comité directeur → Projets (ex. : organisation d'un meeting) :
 * projet → phases → tâches (catégorie, priorité, responsable, date limite, statut…) et planning des bénévoles.
 * Tous les membres du comité voient et modifient tout. Duplication d'une année sur l'autre (dates vidées).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_projects', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->date('event_date')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 12)->default('preparation'); // preparation | en_cours | termine
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('committee_project_phases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('committee_project_id')->constrained('committee_projects')->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('description', 500)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('committee_project_categories', function (Blueprint $table) {
            $table->id();
            $table->string('label', 80);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('committee_project_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('committee_project_id')->constrained('committee_projects')->cascadeOnDelete();
            $table->foreignId('committee_project_phase_id')->nullable()->constrained('committee_project_phases')->nullOnDelete();
            $table->unsignedSmallInteger('number')->default(0);
            $table->string('category', 80)->nullable();
            $table->text('description');
            $table->string('priority', 8)->default('moyenne');        // haute | moyenne | basse
            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('responsible_name', 120)->nullable();      // nom libre si pas de compte
            $table->unsignedSmallInteger('people_needed')->nullable();
            $table->string('helpers', 255)->nullable();               // accompagnant(s) / bénévoles
            $table->date('due_on')->nullable();
            $table->string('status', 10)->default('a_faire');         // a_faire | en_cours | termine | annule
            $table->date('done_on')->nullable();
            $table->string('done_by', 120)->nullable();
            $table->text('comment')->nullable();
            $table->text('notes')->nullable();                        // notes complémentaires
            $table->timestamps();
            $table->index(['committee_project_id', 'status']);
        });

        Schema::create('committee_project_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('committee_project_id')->constrained('committee_projects')->cascadeOnDelete();
            $table->unsignedSmallInteger('number')->default(0);
            $table->string('day', 60)->nullable();          // jour / moment : « Samedi », « Dimanche »
            $table->string('schedule', 80)->nullable();     // horaire : « Matin — 8h à 10h »
            $table->string('task', 255);
            $table->string('required', 120)->nullable();    // bénévoles requis (texte libre)
            $table->unsignedSmallInteger('min_count')->default(0);
            $table->text('volunteers')->nullable();         // bénévole(s) affecté(s), un par ligne ou séparés par des virgules
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        $now = now();
        $categories = ['Accueil', 'Administratif & Compétition', 'Administratif & Réglementaire', 'Communication', 'Communication & Coordination',
            'Communication & Invités', 'Compétition', 'Coordination', 'Finance & Budget', 'Finance & Buvette', 'Finance & Sponsoring',
            'Hébergement & Invités', 'Impression & Documents', 'Logistique & Accueil', 'Logistique & Impression', 'Logistique & Installations',
            'Officiels & Jury', 'RH & Bénévoles', 'Restauration', 'Restauration & Buvette', 'Récompenses & Accueil', 'Récompenses & Podiums',
            'Suivi de projet', 'Sécurité', 'Technique & Chronométrage', 'Technique & Résultats', 'Technique & Sonorisation'];
        foreach ($categories as $i => $label) {
            DB::table('committee_project_categories')->insert(['label' => $label, 'sort_order' => $i + 1, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_project_slots');
        Schema::dropIfExists('committee_project_tasks');
        Schema::dropIfExists('committee_project_categories');
        Schema::dropIfExists('committee_project_phases');
        Schema::dropIfExists('committee_projects');
    }
};
