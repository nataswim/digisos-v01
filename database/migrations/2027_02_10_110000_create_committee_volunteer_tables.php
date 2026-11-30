<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Espace comité directeur (lot 2) :
 * - fiches bénévoles des membres du comité (rôle, missions, actions et interventions, responsabilités,
 *   disponibilités et compétences, validation par le bénévole) ;
 * - missions types (liste modifiable) et charte du bénévole (texte modifiable) ;
 * - suggestions et situations critiques, avec leur suivi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_mission_types', function (Blueprint $table) {
            $table->id();
            $table->string('label', 120);
            $table->string('description', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('volunteer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('role', 150)->nullable();
            $table->json('mission_type_ids')->nullable();
            $table->text('missions')->nullable();
            $table->text('actions')->nullable();             // actions et interventions
            $table->text('responsibilities')->nullable();
            $table->text('availability')->nullable();
            $table->text('skills')->nullable();
            $table->timestamp('content_updated_at')->nullable(); // dernière modification du cadre (rôle, missions…)
            $table->timestamp('validated_at')->nullable();       // « J'ai pris connaissance de mes missions »
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('committee_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->longText('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('committee_suggestions', function (Blueprint $table) {
            $table->id();
            $table->string('type', 12);                       // suggestion | critique
            $table->string('title', 200);
            $table->text('finding');                          // le constat
            $table->text('proposal')->nullable();             // ce que je propose
            $table->string('status', 12)->default('new');     // new | study | action | resolved | closed
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'type']);
        });

        Schema::create('committee_suggestion_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('committee_suggestion_id')->constrained('committee_suggestions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->string('status_change', 12)->nullable();
            $table->timestamps();
        });

        $now = now();
        $missions = [
            ['Présidence', 'Représente le club, anime le comité, garant du projet associatif.'],
            ['Vice-présidence', 'Seconde et remplace la présidence.'],
            ['Trésorerie', 'Budget, comptes, paiements, suivi des recettes et dépenses.'],
            ['Secrétariat', 'Convocations, comptes rendus, courriers, archives, déclarations.'],
            ['Responsable sportif / compétitions', 'Lien avec les entraîneurs, calendrier, engagements, déplacements.'],
            ['Officiels et jury', 'Recrutement, formation et convocation des officiels.'],
            ['Organisation des compétitions à domicile', 'Logistique, bénévoles, chronométrage, accueil des clubs.'],
            ['Communication et réseaux sociaux', 'Actualités, photos (avec autorisations), réseaux sociaux.'],
            ['Site internet', 'Mise à jour du site, comptes, contenus.'],
            ['Partenariats et mécénat', 'Recherche et suivi des partenaires, contreparties.'],
            ['Subventions et collectivités', 'Dossiers de subvention, relations avec la mairie et l\'agglomération.'],
            ['Matériel et équipements', 'Inventaire, achats, entretien du matériel.'],
            ['Transport et déplacements', 'Covoiturage, minibus, hébergements.'],
            ['Événements et convivialité', 'Fêtes du club, buvette, moments conviviaux.'],
            ['Accueil et inscriptions', 'Permanences, dossiers d\'inscription, licences.'],
            ['Boutique du club', 'Commandes, stock, distribution.'],
            ['Référent éthique et intégrité', 'Prévention des violences, écoute, orientation vers les dispositifs officiels.'],
        ];
        foreach ($missions as $i => [$label, $desc]) {
            DB::table('committee_mission_types')->insert(['label' => $label, 'description' => $desc, 'sort_order' => $i + 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        DB::table('committee_settings')->insert(['key' => 'charte_benevole', 'value' => self::CHARTE, 'created_at' => $now, 'updated_at' => $now]);
    }

    private const CHARTE = <<<'TXT'
Charte du bénévole du CNBB — proposition à adapter par le comité

Pourquoi cette charte ?
Le club vit grâce à l'engagement de ses bénévoles. Cette charte donne un cadre clair pour que chacun puisse agir sereinement, avec une dynamique collective, sans perdre d'énergie ni fragiliser l'équipe.

Ce que le club s'engage à faire pour ses bénévoles
- Définir avec chacun son rôle, ses missions et ses responsabilités, par écrit (fiche du bénévole).
- Informer, accompagner et, si besoin, former.
- Respecter les disponibilités de chacun : on peut dire non, ou passer la main.
- Reconnaître et remercier l'engagement de chacun.
- Couvrir les bénévoles par l'assurance du club dans le cadre de leurs missions.

Ce que chaque bénévole s'engage à faire
- Agir dans le cadre de ses missions, et en parler au comité avant de sortir de ce cadre.
- Respecter les décisions prises collectivement, même s'il a exprimé un autre avis.
- Prévenir le plus tôt possible en cas d'indisponibilité, pour qu'une solution soit trouvée.
- Respecter la confidentialité des informations sur les adhérents, en particulier les mineurs.
- Adopter un comportement exemplaire : respect, bienveillance, politesse, avec les nageurs, les familles, les entraîneurs et les autres bénévoles.

Comment nous travaillons ensemble
- Les désaccords se discutent en comité, calmement, sur les faits et les propositions, jamais sur les personnes.
- Un problème se signale avec une proposition de solution (module « Suggestions et situations critiques »).
- Les décisions sont prises en réunion ou par vote, et inscrites au registre des décisions.
- Chacun peut demander de l'aide : personne ne porte seul une mission trop lourde.

Sécurité et intégrité
Toute situation qui met en danger un nageur, en particulier un mineur, doit être signalée sans attendre au président et aux dispositifs officiels (17 ou 112 en urgence, 119, signal-sports@sports.gouv.fr).
TXT;

    public function down(): void
    {
        Schema::dropIfExists('committee_suggestion_comments');
        Schema::dropIfExists('committee_suggestions');
        Schema::dropIfExists('committee_settings');
        Schema::dropIfExists('volunteer_profiles');
        Schema::dropIfExists('committee_mission_types');
    }
};
