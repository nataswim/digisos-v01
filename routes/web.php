<?php

use Illuminate\Support\Facades\Route;

// ========== CONTROLLERS PUBLICS ==========
use App\Http\Controllers\PublicController;
use App\Http\Controllers\PublicFicheController;
use App\Http\Controllers\PublicVideoController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\PublicGalleryController;
use App\Http\Controllers\PublicInstallationController;
use App\Http\Controllers\PublicPlanningController;
use App\Http\Controllers\PublicCompetitionController;
use App\Http\Controllers\PublicPartnerController;
use App\Http\Controllers\PublicShopController;
use App\Http\Controllers\PublicTeamController;
use App\Http\Controllers\PublicLinkController;
use App\Http\Controllers\MemberCompetitionController;
use App\Http\Controllers\EbookController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\PostController;

// ========== CONTROLLERS PROFIL & STATS ==========
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StatsController;

// ========== CONTROLLERS ADMIN ==========
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\DownloadCategoryController;
use App\Http\Controllers\DownloadableController;
use App\Http\Controllers\FicheController;
use App\Http\Controllers\FichesCategoryController;
use App\Http\Controllers\FichesSousCategoryController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PagesCategoryController;
use App\Http\Controllers\BannerController;
use App\Http\Controllers\Admin\AreaPreviewController;
use App\Http\Controllers\Admin\SitemapController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Admin\VideoCategoryController;
use App\Http\Controllers\Admin\VideoLibraryController;
use App\Http\Controllers\Admin\PhotoGalleryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\UserProfileController;
use App\Http\Controllers\Admin\ProfileItemController;

// Architecture spatiale
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\StructureController;
use App\Http\Controllers\Admin\EspaceController;
use App\Http\Controllers\Admin\ZoneController;

// ========== CONTROLLERS ÉDITEUR ==========
use App\Http\Controllers\Editor\EditorDashboardController;
use App\Http\Controllers\Editor\EditorPostController;
use App\Http\Controllers\Editor\EditorFicheController;
use App\Http\Controllers\Editor\EditorVideoController;
use App\Http\Controllers\Editor\EditorMediaController;
use App\Http\Controllers\Editor\EditorStatsController;
use App\Http\Controllers\Editor\EditorPageController;
use App\Http\Controllers\Editor\EditorPhotoGalleryController;

// ========== CONTROLLERS DASHBOARDS RÔLES ==========
use App\Http\Controllers\User\UserDashboardController;
use App\Http\Controllers\Visitor\VisitorDashboardController;
use App\Http\Controllers\User\UserProfileController as UserUserProfileController;

// =============================================================================
// ROUTES PUBLIQUES
// =============================================================================

// ========== RECHERCHE GLOBALE ==========
Route::get('/recherche', [SearchController::class, 'index'])->name('search');

// ========== SITEMAP XML ==========
// Fichier généré depuis l'administration (storage/app/sitemap.xml) ; à défaut, construit à partir des adresses approuvées.
Route::get('/sitemap.xml', function (\App\Services\SitemapService $sitemap) {
    $headers = ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600'];
    $path = \App\Services\SitemapService::filePath();

    if (file_exists($path)) {
        return response()->file($path, $headers);
    }

    abort_unless(\App\Models\SitemapUrl::forSitemap()->exists(), 404);

    return response($sitemap->buildXml(), 200, $headers);
})->name('sitemap.xml');

// ========== PAGES DU SITE ==========
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::view('/about', 'public.about')->name('about');
Route::view('/accessibilite', 'public.accessibility')->name('accessibility');
Route::get('/cookies',                   [PublicController::class, 'cookies'])->name('cookies');
Route::get('/fonctionnalites',           [PublicController::class, 'features'])->name('features');
Route::get('/mentions-legales',          [PublicController::class, 'legal'])->name('legal');
Route::get('/politique-confidentialite', [PublicController::class, 'privacy'])->name('privacy');
Route::get('/plans-inscription',         [PublicController::class, 'pricing'])->name('pricing');

// Dossier d'inscription en ligne (public, sans compte obligatoire ; reprise par lien secret)
Route::prefix('inscription/dossier')->name('registration.')->controller(\App\Http\Controllers\PublicRegistrationController::class)->group(function () {
    Route::get('/', 'start')->name('start');
    Route::post('/', 'create')->middleware('throttle:10,1,rg-create')->name('create');
    Route::get('/{token}', 'show')->name('show');
    Route::get('/{token}/pdf', 'download')->middleware('throttle:30,1,rg-pdf')->name('pdf');
    Route::post('/{token}/terminer', 'finish')->middleware('throttle:10,1,rg-finish')->name('finish');
    Route::post('/{token}/pieces', 'upload')->middleware('throttle:30,1,rg-upload')->name('upload');
    Route::delete('/{token}/pieces/{file}', 'removeFile')->name('files.destroy');
    Route::get('/{token}/{step}', 'step')->name('step');
    Route::post('/{token}/{step}', 'save')->middleware('throttle:120,1,rg-save')->name('save');
});
Route::get('/contact',                   [PublicController::class, 'contact'])->name('contact');
Route::post('/contact',                  [PublicController::class, 'contactSend'])->middleware('throttle:5,1')->name('contact.send');
Route::get('/revue-de-presse',           [PublicController::class, 'press'])->name('press');
// Toutes les rubriques : les pages du site classées par thème (lien depuis l'accueil et le pied de page)
Route::view('/toutes-les-rubriques', 'public.sections')->name('sections');

// ========== PLANNING (module Planning, géré dans l'administration) ==========
Route::get('/groupes-et-horaires', PublicPlanningController::class)->name('schedule');
Route::get('/parcours-du-nageur', \App\Http\Controllers\PublicParcoursController::class)->name('parcours');
Route::view('/parcours-du-nageur/role-des-parents', 'public.parents')->name('parcours.parents');

// Outils & calculateurs (contenus Nataswim, Hassan EL HAOUAT)
Route::prefix('outils')->name('tools.')->group(function () {
    Route::view('/', 'public.tools.index')->name('index');
    foreach ([
        'imc', 'masse-grasse', 'calories', 'tdee', 'kcal-macros', 'hydratation',
        'chronometre', 'chronometre-pro', 'vnc', 'predicteur', 'planificateur-natation', 'efficacite-technique',
        'zones-cardiaques', 'coherence-cardiaque', 'planificateur-course', 'charge-maximale', 'condition-physique',
        'carte-interactive', 'planificateur-triathlon', 'departs',
    ] as $tool) {
        Route::view('/'.$tool, 'public.tools.'.$tool)->name($tool);
    }
});

// ========== GRILLES DE QUALIFICATION (publiées par l'administrateur, sans aucun nom de nageur) ==========
Route::get('/grilles-de-qualification', [\App\Http\Controllers\PublicQualificationController::class, 'index'])->name('qualifications.index');
Route::get('/grilles-de-qualification/{slug}', [\App\Http\Controllers\PublicQualificationController::class, 'show'])->name('qualifications.show');

// ========== COMPÉTITIONS (module Compétitions) ==========
Route::get('/records', [\App\Http\Controllers\PublicRecordController::class, 'index'])->name('records.index');
Route::get('/records/battus-cette-saison', [\App\Http\Controllers\PublicRecordController::class, 'beaten'])->name('records.beaten');
Route::get('/competitions',                                        [PublicCompetitionController::class, 'index'])->name('competitions.index');
Route::get('/competitions.ics',                                    [PublicCompetitionController::class, 'calendar'])->name('competitions.calendar');
Route::get('/competitions/categorie/{categorie}',                  [PublicCompetitionController::class, 'index'])
    ->where('categorie', 'club|extra|speciale|decouverte|animation')->name('competitions.category');
Route::get('/competitions/{competition}',                          [PublicCompetitionController::class, 'show'])->name('competitions.show');
Route::get('/competitions/{competition}/agenda.ics',               [PublicCompetitionController::class, 'calendarOne'])->name('competitions.calendar.one');
Route::get('/competitions/{competition}/documents/{document}',     [PublicCompetitionController::class, 'document'])->name('competitions.document');

// ========== PARTENAIRES (module Partenaires) ==========
Route::get('/partenaires',           [PublicPartnerController::class, 'index'])->name('partners.index');
Route::get('/partenaires/{partner}', [PublicPartnerController::class, 'show'])->name('partners.show');

// ========== SOUTENIR LE CLUB (mécénat d'entreprise, dons des particuliers) ==========
Route::view('/devenir-mecene', 'public.support.mecenat')->name('support.mecenat');
Route::view('/faire-un-don',   'public.support.dons')->name('support.donation');

// ========== BOUTIQUE VITRINE (module Boutique) ==========
Route::get('/boutique',                         [PublicShopController::class, 'index'])->name('shop.index');
Route::get('/boutique/{category}',              [PublicShopController::class, 'category'])->name('shop.category');
Route::get('/boutique/{category}/{product}',    [PublicShopController::class, 'show'])->name('shop.show');

// ========== L'ÉQUIPE DU CLUB (module Équipe) ==========
Route::get('/equipe-du-club', [PublicTeamController::class, 'index'])->name('team.index');

// ========== LIENS UTILES (module Liens utiles) ==========
Route::get('/liens-utiles', [PublicLinkController::class, 'index'])->name('links.index');

// ========== POSTS PUBLICS ==========
Route::get('/posts',                     [PostController::class, 'indexPublic'])->name('posts.public.index');
Route::get('/posts/tag/{tag}',           [PostController::class, 'byTag'])->name('posts.public.tag');
Route::get('/posts/category/{category}', [PostController::class, 'byCategory'])->name('posts.public.category');
Route::get('/posts/{post}',              [PostController::class, 'showPublic'])->name('posts.public.show');

// ========== VIDÉOS PUBLIQUES ==========
Route::prefix('videos')->name('public.videos.')->group(function () {
    Route::get('/',                    [PublicVideoController::class, 'index'])->name('index');
    Route::get('/category/{category}', [PublicVideoController::class, 'category'])->name('category');
    Route::get('/{video}',             [PublicVideoController::class, 'show'])->name('show');
});

// ========== PAGES PUBLIQUES ==========
Route::prefix('pages')->name('public.pages.')->group(function () {
    Route::get('/',                  [PublicPageController::class, 'index'])->name('index');
    Route::get('/{category}',        [PublicPageController::class, 'category'])->name('category');
    Route::get('/{category}/{page}', [PublicPageController::class, 'show'])->name('show');
});

// ========== EBOOKS PUBLICS ==========
Route::prefix('ebook')->name('ebook.')->group(function () {
    Route::get('/',                                      [EbookController::class, 'index'])->name('index');
    Route::get('/recherche',                             [EbookController::class, 'search'])->name('search');
    Route::get('/{category}',                            [EbookController::class, 'category'])->name('category');
    Route::get('/{category}/{downloadable}',             [EbookController::class, 'show'])->name('show');
    Route::get('/{category}/{downloadable}/telecharger', [EbookController::class, 'download'])->name('download');
});

// ========== FICHES PUBLIQUES ==========
// Fiche rangée dans une catégorie mais sans sous-catégorie (redirige vers l'adresse complète si elle en a une)
Route::get('/fiche/{fiche}', [PublicFicheController::class, 'direct'])->name('public.fiches.direct');
Route::prefix('fiches')->name('public.fiches.')->group(function () {
    Route::get('/',                                  [PublicFicheController::class, 'index'])->name('index');
    Route::get('/{category}',                        [PublicFicheController::class, 'category'])->name('category');
    Route::get('/{category}/{sousCategory}',         [PublicFicheController::class, 'sousCategory'])->name('sous-category');
    Route::get('/{category}/{sousCategory}/{fiche}', [PublicFicheController::class, 'show'])->name('show');
});

// ========== GALERIES PUBLIQUES ==========
Route::prefix('galeries')->name('galleries.')->group(function () {
    Route::get('/',               [PublicGalleryController::class, 'index'])->name('index');
    Route::get('/{photoGallery}', [PublicGalleryController::class, 'show'])->name('show');
});

// ========== OÙ NAGER (SwimSpot) : piscines et lieux de baignade ==========
Route::get('/swimspot',               [\App\Http\Controllers\SwimSpotPublicController::class, 'index'])->name('swimspot.index');
Route::get('/swimspot/{spot}',        [\App\Http\Controllers\SwimSpotPublicController::class, 'show'])->name('swimspot.show');

// Anciennes adresses du module Installations : redirections permanentes (les noms de route sont gardés)
Route::prefix('installations')->name('public.installations.')->group(function () {
    Route::get('/',                         [\App\Http\Controllers\SwimSpotPublicController::class, 'legacy'])->name('index');
    Route::get('/structures/{structure}',   [\App\Http\Controllers\SwimSpotPublicController::class, 'legacyIndex'])->name('structure');
    Route::get('/espaces/{espace}',         [\App\Http\Controllers\SwimSpotPublicController::class, 'legacyIndex'])->name('espace');
    Route::get('/zones/{zone}',             [\App\Http\Controllers\SwimSpotPublicController::class, 'legacyIndex'])->name('zone');
    Route::get('/{slug}',                   [\App\Http\Controllers\SwimSpotPublicController::class, 'legacy'])->name('service');
});


// =============================================================================
// ROUTES AUTHENTIFICATION
// =============================================================================

require __DIR__.'/auth.php';

// =============================================================================
// ESPACE VISITOR
// =============================================================================

Route::middleware(['auth', 'verified'])->prefix('visitor')->name('visitor.')->group(function () {
    Route::get('/dashboard', VisitorDashboardController::class)->name('dashboard');
    Route::get('/comment-utiliser-l-application', [\App\Http\Controllers\AppGuideController::class, 'visitor'])->name('guide');
});

// =============================================================================
// ESPACE USER
// =============================================================================

Route::middleware(['auth', 'verified'])->prefix('user')->name('user.')->group(function () {
    Route::get('/dashboard', UserDashboardController::class)->name('dashboard');
    // Comment utiliser l'application : guide simple de l'espace adhérent (Première fois, Je veux…, FAQ)
    Route::get('/comment-utiliser-l-application', [\App\Http\Controllers\AppGuideController::class, 'member'])->name('guide');

    // Fiche de profil enrichi (lecture seule)
    Route::get('/ma-fiche', [UserUserProfileController::class, 'show'])->name('user-profile.show');

    // Mes compétitions : convocations des nageurs rattachés au compte (module Compétitions, V2)
    Route::get('/mes-competitions', [MemberCompetitionController::class, 'index'])->name('competitions.index');

    // Assiduité aux entraînements des nageurs rattachés au compte (module Émargement)
    Route::get('/assiduite', \App\Http\Controllers\User\MemberPresenceController::class)->name('presence.index');

    // Mes présences : la famille annonce si le nageur vient aux prochaines séances (module Émargement)
    Route::get('/mes-presences', [\App\Http\Controllers\User\MemberPresenceIntentController::class, 'index'])->name('presence-intents.index');
    Route::put('/mes-presences', [\App\Http\Controllers\User\MemberPresenceIntentController::class, 'update'])->middleware('throttle:60,1')->name('presence-intents.update');
    Route::post('/mes-presences/periode', [\App\Http\Controllers\User\MemberPresenceIntentController::class, 'range'])->middleware('throttle:20,1')->name('presence-intents.range');
    Route::put('/mes-presences/{swimmer}/jours', [\App\Http\Controllers\User\MemberPresenceIntentController::class, 'days'])->whereNumber('swimmer')->middleware('throttle:30,1')->name('presence-intents.days');

    // Mes performances : temps des nageurs rattachés au compte (module Performances)
    Route::get('/performances', \App\Http\Controllers\User\MemberPerformanceController::class)->name('performances.index');

    // Mes entraînements : séances publiées par les coachs (module Séances)
    Route::get('/entrainements', [\App\Http\Controllers\User\MemberTrainingController::class, 'index'])->name('training.index');
    Route::get('/entrainements/{training}', [\App\Http\Controllers\User\MemberTrainingController::class, 'show'])->whereNumber('training')->name('training.show');
    Route::get('/entrainements/{training}/lancer', [\App\Http\Controllers\User\MemberTrainingController::class, 'run'])->whereNumber('training')->name('training.run');
    Route::post('/entrainements/{training}/fait', [\App\Http\Controllers\User\MemberTrainingController::class, 'complete'])->whereNumber('training')->middleware('throttle:30,1')->name('training.complete');
    Route::delete('/entrainements/{training}/fait/{swimmer}', [\App\Http\Controllers\User\MemberTrainingController::class, 'uncomplete'])->whereNumber('training')->whereNumber('swimmer')->name('training.uncomplete');
    // Mes séances : liste des séances (tri par date ou type), dont les séances individuelles
    Route::get('/mes-seances', [\App\Http\Controllers\User\MemberSessionController::class, 'index'])->name('sessions.index');
    Route::put('/mes-competitions/{attendance}', [MemberCompetitionController::class, 'respond'])
        ->whereNumber('attendance')->middleware('throttle:30,1')->name('competitions.respond');
    // Covoiturage : « Je l'emmène » (famille du conducteur) et retrait d'une voiture
    Route::post('/mes-competitions/{attendance}/covoiturage', [MemberCompetitionController::class, 'storeRide'])
        ->whereNumber('attendance')->middleware('throttle:30,1')->name('competitions.rides.store');
    Route::delete('/mes-competitions/covoiturage/{ride}', [MemberCompetitionController::class, 'destroyRide'])
        ->whereNumber('ride')->name('competitions.rides.destroy');

    // Mes messages : conversations privées avec l'équipe du club (module Messagerie)
    Route::controller(\App\Http\Controllers\Messages\MemberMessageController::class)->prefix('messages')->name('messages.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nouveau', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
        Route::get('/{conversation}', 'show')->whereNumber('conversation')->name('show');
        Route::post('/{conversation}', 'reply')->whereNumber('conversation')->middleware('throttle:20,1')->name('reply');
    });

    // Mes suggestions : idées pour améliorer le club, transmises au comité directeur (titre + texte)
    Route::get('/mes-suggestions', [\App\Http\Controllers\User\MemberSuggestionController::class, 'index'])->name('suggestions.index');
    Route::post('/mes-suggestions', [\App\Http\Controllers\User\MemberSuggestionController::class, 'store'])->middleware('throttle:10,1')->name('suggestions.store');
    Route::delete('/mes-suggestions/{suggestion}', [\App\Http\Controllers\User\MemberSuggestionController::class, 'destroy'])->whereNumber('suggestion')->name('suggestions.destroy');

    // Mes documents : attestations d'adhésion et de paiement (PDF), état du dossier
    Route::get('/mes-documents', [\App\Http\Controllers\User\MemberDocumentController::class, 'index'])->name('documents.index');
    Route::get('/mes-documents/{membership}/{kind}', [\App\Http\Controllers\User\MemberDocumentController::class, 'download'])
        ->whereNumber('membership')->whereIn('kind', ['adhesion', 'paiement'])->name('documents.download');

    // Mon agenda : lien d'abonnement (iCal) aux entraînements et compétitions des nageurs du compte
    Route::get('/mon-agenda', [\App\Http\Controllers\User\MemberAgendaController::class, 'show'])->name('agenda.show');
    Route::post('/mon-agenda/nouveau-lien', [\App\Http\Controllers\User\MemberAgendaController::class, 'regenerate'])->middleware('throttle:10,1')->name('agenda.regenerate');

    // Profil utilisateur (édition des infos de base)
    Route::get('/profile/edit', [ProfileController::class, 'editUser'])->name('profile.edit');
    Route::patch('/profile',    [ProfileController::class, 'updateUserProfile'])->name('profile.update');
});

// =============================================================================
// PROFIL UTILISATEUR
// =============================================================================

Route::middleware('auth')->group(function () {
    Route::get('/profile',    [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile',  [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// =============================================================================
// APPLICATION INSTALLABLE (PWA) ET NOTIFICATIONS
// =============================================================================

Route::get('/application', [\App\Http\Controllers\PushController::class, 'show'])->name('app.install');

// Agenda (iCal) d'un compte : lien secret, lu par l'application d'agenda du téléphone, sans connexion
Route::get('/agenda/{token}.ics', [\App\Http\Controllers\User\MemberAgendaController::class, 'feed'])
    ->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:60,1')->name('agenda.feed');
// Abonnement d'un téléphone : comptes connectés et visiteurs sans compte (infos du club seulement)
Route::prefix('application')->name('push.')->controller(\App\Http\Controllers\PushController::class)->group(function () {
    Route::post('/abonnement', 'subscribe')->middleware('throttle:20,1')->name('subscribe');
    Route::delete('/abonnement', 'unsubscribe')->middleware('throttle:20,1')->name('unsubscribe');
});
Route::middleware('auth')->prefix('application')->name('push.')->controller(\App\Http\Controllers\PushController::class)->group(function () {
    Route::put('/preferences', 'preferences')->name('preferences');
    Route::post('/essai', 'test')->middleware('throttle:5,1')->name('test');
});
Route::middleware(['auth', 'verified', 'can:access-coach'])->prefix('notifications')->name('push.broadcast.')->controller(\App\Http\Controllers\PushBroadcastController::class)->group(function () {
    Route::get('/envoyer', 'create')->name('create');
    Route::post('/envoyer', 'store')->middleware('throttle:10,1')->name('store');
    Route::post('/essai', 'test')->middleware('throttle:10,1')->name('test');
});
// « Mes notifications » (cloche) : tous les comptes connectés
Route::middleware('auth')->get('/mes-notifications', [\App\Http\Controllers\AppNotificationController::class, 'index'])->name('notifications.inbox');

// =============================================================================
// STATISTIQUES (User, Editor, Admin)
// =============================================================================

Route::middleware(['auth', 'verified'])->prefix('stats')->name('stats.')->group(function () {
    Route::get('/', [StatsController::class, 'index'])->name('index');
    Route::get('/api', [StatsController::class, 'api'])->name('api');
});

// =============================================================================
// ESPACE COMITÉ DIRECTEUR (administrateurs et comptes autorisés par l'admin)
// =============================================================================

Route::middleware(['auth', 'verified', 'can:access-committee'])->prefix('comite-directeur')->name('committee.')
    ->controller(\App\Http\Controllers\Committee\CommitteeController::class)->group(function () {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('/mode-d-emploi', 'guide')->name('guide');
        Route::get('/adherents', 'members')->name('members');
        Route::get('/liste-des-adherents', 'roster')->name('roster');
        Route::get('/sportif', 'sport')->name('sport');
        Route::get('/analyse-performances', 'performances')->name('performances');
        Route::get('/nageurs-par-competition', 'swimmers')->name('swimmers');
        Route::get('/nageurs-par-competition/export.csv', 'swimmersCsv')->name('swimmers.csv');
        Route::get('/nageurs-par-competition/{competition}/bilan.pdf', 'swimmersPdf')->name('swimmers.pdf');
        Route::get('/assiduite', 'attendance')->name('attendance');
        // Frais des coachs : tout le comité (lecture) ; « Remboursé le » : administrateurs
        Route::get('/frais-coachs', [\App\Http\Controllers\Committee\CoachExpensesController::class, 'index'])->name('expenses.index');
        Route::get('/frais-coachs/pdf', [\App\Http\Controllers\Committee\CoachExpensesController::class, 'pdf'])->name('expenses.pdf');
        Route::get('/frais-coachs/export.csv', [\App\Http\Controllers\Committee\CoachExpensesController::class, 'csv'])->name('expenses.csv');
        Route::put('/frais-coachs/remboursement', [\App\Http\Controllers\Committee\CoachExpensesController::class, 'reimburse'])->name('expenses.reimburse');
        Route::get('/vie-du-club', 'club')->name('club');
    });

// Travail du comité : réunions, décisions, votes en ligne, actions (tous les membres du comité)
Route::middleware(['auth', 'verified', 'can:access-committee'])->prefix('comite-directeur')->name('committee.')->group(function () {
    Route::controller(\App\Http\Controllers\Committee\MeetingController::class)->prefix('reunions')->name('meetings.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nouvelle', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{meeting}', 'show')->name('show');
        Route::get('/{meeting}/modifier', 'edit')->name('edit');
        Route::put('/{meeting}', 'update')->name('update');
        Route::delete('/{meeting}', 'destroy')->name('destroy');
        Route::put('/{meeting}/presence', 'attendance')->name('attendance');
        Route::post('/{meeting}/ordre-du-jour', 'addAgendaItem')->name('agenda.store');
        Route::patch('/{meeting}/ordre-du-jour/{item}', 'moveAgendaItem')->name('agenda.move');
        Route::delete('/{meeting}/ordre-du-jour/{item}', 'deleteAgendaItem')->name('agenda.destroy');
        Route::put('/{meeting}/compte-rendu', 'minutes')->name('minutes');
        Route::post('/{meeting}/decisions', 'addDecision')->name('decisions.store');
        Route::post('/{meeting}/actions', 'addTask')->name('tasks.store');
    });

    Route::controller(\App\Http\Controllers\Committee\DecisionController::class)->prefix('decisions')->name('decisions.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{decision}/modifier', 'edit')->name('edit');
        Route::put('/{decision}', 'update')->name('update');
        Route::delete('/{decision}', 'destroy')->name('destroy');
    });

    Route::controller(\App\Http\Controllers\Committee\PollController::class)->prefix('votes')->name('polls.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nouveau', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{poll}', 'show')->name('show');
        Route::put('/{poll}/voter', 'vote')->middleware('throttle:30,1')->name('vote');
        Route::patch('/{poll}/clore', 'close')->name('close');
        Route::post('/{poll}/decision', 'toDecision')->name('decision');
        Route::delete('/{poll}', 'destroy')->name('destroy');
    });

    Route::controller(\App\Http\Controllers\Committee\VolunteerController::class)->prefix('benevoles')->name('volunteers.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/missions', 'missions')->name('missions');
        Route::post('/missions', 'storeMission')->name('missions.store');
        Route::put('/missions/{mission}', 'updateMission')->name('missions.update');
        Route::delete('/missions/{mission}', 'destroyMission')->name('missions.destroy');
        Route::get('/charte', 'charter')->name('charter');
        Route::put('/charte', 'updateCharter')->name('charter.update');
        Route::put('/ma-fiche', 'updateMine')->name('mine.update');
        Route::post('/ma-fiche/valider', 'validateMine')->name('mine.validate');
        Route::get('/{user}', 'show')->whereNumber('user')->name('show');
        Route::get('/{user}/modifier', 'edit')->whereNumber('user')->name('edit');
        Route::put('/{user}', 'update')->whereNumber('user')->name('update');
    });

    Route::controller(\App\Http\Controllers\Committee\SuggestionController::class)->prefix('suggestions')->name('suggestions.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nouvelle', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{suggestion}', 'show')->name('show');
        Route::get('/{suggestion}/modifier', 'edit')->name('edit');
        Route::put('/{suggestion}', 'update')->name('update');
        Route::post('/{suggestion}/suivi', 'comment')->name('comment');
        Route::post('/{suggestion}/reponse', 'reply')->middleware('throttle:20,1')->name('reply');
        Route::delete('/{suggestion}', 'destroy')->name('destroy');
    });

    // Congés des salariés : admin et membres « Accès RH » ; le président seul répond (contrôle dans le contrôleur)
    Route::middleware('can:view-coach-hr')->controller(\App\Http\Controllers\Committee\LeaveController::class)->prefix('conges')->name('leaves.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{leave}', 'show')->whereNumber('leave')->name('show');
        Route::put('/{leave}/reponse', 'decide')->whereNumber('leave')->middleware('throttle:30,1')->name('decide');
        Route::get('/{leave}/pdf', 'pdf')->whereNumber('leave')->name('pdf');
        Route::get('/{leave}/justificatifs/{file}', 'file')->whereNumber('leave')->scopeBindings()->name('file');
    });
    // Convention collective du sport (CCNS) : page d'information pour tout le comité
    Route::get('/convention-collective', [\App\Http\Controllers\HrInfoController::class, 'committee'])->name('ccns');

    // Heures des coachs : admin et membres « Accès RH coachs »
    Route::middleware('can:view-coach-hr')->prefix('heures-coachs')->name('hr.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Committee\CoachHrSummaryController::class, 'index'])->name('index');
        // Simulations de saison (lecture seule ; créées par l'admin)
        Route::controller(\App\Http\Controllers\Committee\CoachHrSimulationController::class)->prefix('simulations')->name('simulations.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{simulation}', 'show')->whereNumber('simulation')->name('show');
            Route::get('/{simulation}/pdf', 'pdf')->whereNumber('simulation')->name('pdf');
            Route::get('/{simulation}/export.csv', 'csv')->whereNumber('simulation')->name('csv');
        });
        Route::get('/{coach}', [\App\Http\Controllers\Coach\CoachHoursController::class, 'showCoach'])->name('show');
        Route::get('/{coach}/pdf', [\App\Http\Controllers\Coach\CoachHoursController::class, 'pdfCoach'])->name('pdf');
    });

    // Projets du club (phases, tâches, planning des bénévoles)
    Route::controller(\App\Http\Controllers\Committee\ProjectController::class)->prefix('projets')->name('projects.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nouveau', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/categories', 'categories')->name('categories');
        Route::post('/categories', 'storeCategory')->name('categories.store');
        Route::put('/categories/{category}', 'updateCategory')->name('categories.update');
        Route::delete('/categories/{category}', 'destroyCategory')->name('categories.destroy');
        Route::get('/{project}', 'show')->name('show');
        Route::get('/{project}/modifier', 'edit')->name('edit');
        Route::put('/{project}', 'update')->name('update');
        Route::delete('/{project}', 'destroy')->name('destroy');
        Route::post('/{project}/dupliquer', 'duplicate')->name('duplicate');
        Route::get('/{project}/pdf', 'pdf')->name('pdf');
        Route::get('/{project}/csv', 'csv')->name('csv');
        Route::post('/{project}/phases', 'storePhase')->name('phases.store');
        Route::put('/{project}/phases/{phase}', 'updatePhase')->name('phases.update');
        Route::patch('/{project}/phases/{phase}/deplacer', 'movePhase')->name('phases.move');
        Route::delete('/{project}/phases/{phase}', 'destroyPhase')->name('phases.destroy');
        Route::post('/{project}/taches', 'storeTask')->name('tasks.store');
        Route::get('/{project}/taches/{task}/modifier', 'editTask')->name('tasks.edit');
        Route::put('/{project}/taches/{task}', 'updateTask')->name('tasks.update');
        Route::patch('/{project}/taches/{task}/statut', 'taskStatus')->name('tasks.status');
        Route::delete('/{project}/taches/{task}', 'destroyTask')->name('tasks.destroy');
        Route::post('/{project}/benevoles', 'storeSlot')->name('slots.store');
        Route::get('/{project}/benevoles/{slot}/modifier', 'editSlot')->name('slots.edit');
        Route::put('/{project}/benevoles/{slot}', 'updateSlot')->name('slots.update');
        Route::delete('/{project}/benevoles/{slot}', 'destroySlot')->name('slots.destroy');
    });

    // Dépenses du club : tout le comité (ajout, validation par un autre membre, payée) ; types et catégories : admin
    Route::controller(\App\Http\Controllers\Committee\SpendingController::class)->prefix('depenses')->name('spending.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nouvelle', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:30,1')->name('store');
        Route::get('/export.csv', 'csv')->name('csv');
        Route::get('/export.pdf', 'pdf')->name('pdf');
        Route::put('/budget', 'budgets')->name('budgets');
        Route::post('/reglages/{kind}', 'storeSetting')->whereIn('kind', ['type', 'categorie'])->name('settings.store');
        Route::put('/reglages/{kind}/{id}', 'updateSetting')->whereIn('kind', ['type', 'categorie'])->whereNumber('id')->name('settings.update');
        Route::delete('/reglages/{kind}/{id}', 'destroySetting')->whereIn('kind', ['type', 'categorie'])->whereNumber('id')->name('settings.destroy');
        Route::get('/{spending}', 'show')->whereNumber('spending')->name('show');
        Route::get('/{spending}/modifier', 'edit')->whereNumber('spending')->name('edit');
        Route::put('/{spending}', 'update')->whereNumber('spending')->middleware('throttle:30,1')->name('update');
        Route::delete('/{spending}', 'destroy')->whereNumber('spending')->name('destroy');
        Route::post('/{spending}/decision', 'review')->whereNumber('spending')->name('review');
        Route::post('/{spending}/paiement', 'pay')->whereNumber('spending')->name('pay');
        Route::get('/{spending}/justificatifs/{file}', 'file')->whereNumber('spending')->whereNumber('file')->name('file');
        Route::delete('/{spending}/justificatifs/{file}', 'destroyFile')->whereNumber('spending')->whereNumber('file')->name('file.destroy');
    });

    // Trésorerie : synthèse, recettes (attendue → encaissée), devis (acceptés par le bureau, transformables en dépense)
    Route::prefix('tresorerie')->name('treasury.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Committee\TreasuryController::class, 'index'])->name('index');
        Route::get('/synthese.pdf', [\App\Http\Controllers\Committee\TreasuryController::class, 'pdf'])->name('pdf');

        Route::controller(\App\Http\Controllers\Committee\ReceiptController::class)->prefix('recettes')->name('receipts.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/nouvelle', 'create')->name('create');
            Route::post('/', 'store')->middleware('throttle:30,1')->name('store');
            Route::get('/export.csv', 'csv')->name('csv');
            Route::get('/export.pdf', 'pdf')->name('pdf');
            Route::put('/objectifs', 'targets')->name('targets');
            Route::post('/categories', 'storeCategory')->name('categories.store');
            Route::put('/categories/{category}', 'updateCategory')->whereNumber('category')->name('categories.update');
            Route::delete('/categories/{category}', 'destroyCategory')->whereNumber('category')->name('categories.destroy');
            Route::get('/{receipt}', 'show')->whereNumber('receipt')->name('show');
            Route::get('/{receipt}/modifier', 'edit')->whereNumber('receipt')->name('edit');
            Route::put('/{receipt}', 'update')->whereNumber('receipt')->middleware('throttle:30,1')->name('update');
            Route::delete('/{receipt}', 'destroy')->whereNumber('receipt')->name('destroy');
            Route::post('/{receipt}/statut', 'status')->whereNumber('receipt')->name('status');
            Route::get('/{receipt}/justificatifs/{file}', 'file')->whereNumber('receipt')->whereNumber('file')->name('file');
            Route::delete('/{receipt}/justificatifs/{file}', 'destroyFile')->whereNumber('receipt')->whereNumber('file')->name('file.destroy');
        });

        Route::controller(\App\Http\Controllers\Committee\QuoteController::class)->prefix('devis')->name('quotes.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/nouveau', 'create')->name('create');
            Route::post('/', 'store')->middleware('throttle:30,1')->name('store');
            Route::get('/export.csv', 'csv')->name('csv');
            Route::get('/{quote}', 'show')->whereNumber('quote')->name('show');
            Route::get('/{quote}/modifier', 'edit')->whereNumber('quote')->name('edit');
            Route::put('/{quote}', 'update')->whereNumber('quote')->middleware('throttle:30,1')->name('update');
            Route::delete('/{quote}', 'destroy')->whereNumber('quote')->name('destroy');
            Route::post('/{quote}/decision', 'decide')->whereNumber('quote')->name('decide');
            Route::post('/{quote}/depense', 'convert')->whereNumber('quote')->name('convert');
            Route::get('/{quote}/fichiers/{file}', 'file')->whereNumber('quote')->whereNumber('file')->name('file');
            Route::delete('/{quote}/fichiers/{file}', 'destroyFile')->whereNumber('quote')->whereNumber('file')->name('file.destroy');
        });
    });

    Route::controller(\App\Http\Controllers\Committee\ToolsController::class)->group(function () {
        Route::get('/documents', 'documents')->name('documents.index');
        Route::post('/documents', 'storeDocument')->middleware('throttle:30,1')->name('documents.store');
        Route::get('/documents/{document}', 'downloadDocument')->name('documents.download');
        Route::delete('/documents/{document}', 'destroyDocument')->name('documents.destroy');

        Route::get('/echeancier', 'deadlines')->name('deadlines.index');
        Route::post('/echeancier', 'storeDeadline')->name('deadlines.store');
        Route::get('/echeancier/{deadline}/modifier', 'editDeadline')->name('deadlines.edit');
        Route::put('/echeancier/{deadline}', 'updateDeadline')->name('deadlines.update');
        Route::patch('/echeancier/{deadline}/fait', 'toggleDeadline')->name('deadlines.toggle');
        Route::delete('/echeancier/{deadline}', 'destroyDeadline')->name('deadlines.destroy');

        Route::get('/assemblee-generale', 'ag')->name('ag.index');
        Route::put('/assemblee-generale', 'updateAg')->name('ag.update');

        Route::get('/discussion', 'discussion')->name('discussion.index');
        Route::post('/discussion', 'storePost')->middleware('throttle:30,1')->name('discussion.store');
        Route::delete('/discussion/{post}', 'destroyPost')->name('discussion.destroy');
    });

    Route::controller(\App\Http\Controllers\Committee\TaskController::class)->prefix('actions')->name('tasks.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{task}/modifier', 'edit')->name('edit');
        Route::put('/{task}', 'update')->name('update');
        Route::patch('/{task}/statut', 'status')->name('status');
        Route::delete('/{task}', 'destroy')->name('destroy');
    });
});

// =============================================================================
// RANKING DU CLUB : classements, statistiques et fiches des nageurs, publics
// =============================================================================

Route::prefix('ranking-club')->name('club-rankings.')->controller(\App\Http\Controllers\ClubRankingController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/statistiques', 'stats')->name('stats');
    Route::get('/nageur', 'swimmer')->name('swimmer'); // ancienne adresse → redirection
    Route::get('/nageur/{slug}', 'profile')->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('profile');
});

// =============================================================================
// ESPACE ADMIN
// =============================================================================

Route::middleware(['auth', 'verified', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function () {

    // ========== DASHBOARD ==========
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

    // Aperçu des espaces (public, visiteur, adhérent, éditeur)
    Route::get('/apercu-des-espaces', AreaPreviewController::class)->name('area-preview');

    // ========== POSTS ==========
    Route::post('posts/bulk-action', [PostController::class, 'bulkAction'])->name('posts.bulk-action');
    Route::resource('posts', PostController::class);

    // ========== CATÉGORIES ==========
    Route::post('categories/bulk-action', [CategoryController::class, 'bulkAction'])->name('categories.bulk-action');
    Route::resource('categories', CategoryController::class);

    // ========== TAGS ==========
    Route::post('tags/bulk-action', [TagController::class, 'bulkAction'])->name('tags.bulk-action');
    Route::resource('tags', TagController::class);

    // ========== PAGES STATIQUES ==========
    Route::post('pages/bulk-action',            [PageController::class, 'bulkAction'])->name('pages.bulk-action');
    Route::post('pages/bulk-assign-categories', [PageController::class, 'bulkAssignCategories'])->name('pages.bulk-assign-categories');
    Route::resource('pages', PageController::class)->parameters(['pages' => 'page']);
    Route::resource('pages-categories', PagesCategoryController::class);

    // ========== BANNIÈRES ==========
    Route::resource('banners', BannerController::class);
    Route::prefix('banners/{banner}/slides')->name('banners.slides.')->group(function () {
        Route::post('/',          [BannerController::class, 'storeSlide'])->name('store');
        Route::put('/{slide}',    [BannerController::class, 'updateSlide'])->name('update');
        Route::delete('/{slide}', [BannerController::class, 'destroySlide'])->name('destroy');
        Route::post('/reorder',   [BannerController::class, 'reorderSlides'])->name('reorder');
    });

    // ========== UTILISATEURS ==========
    Route::post('users/bulk-action',         [UserController::class, 'bulkAction'])->name('users.bulk-action');
    Route::patch('users/{user}/update-role', [UserController::class, 'updateRole'])->name('users.update-role');
    Route::resource('users', UserController::class);
    Route::resource('roles', RoleController::class);
    Route::resource('permissions', PermissionController::class);

    // ========== FICHES UTILISATEURS ==========
    Route::resource('user-profiles', UserProfileController::class)
         ->parameters(['user-profiles' => 'user'])
         ->except(['index']);

    Route::get('user-profiles', [UserProfileController::class, 'index'])
         ->name('user-profiles.index');

    // Items de contenu (blocs titre + description) — gestion admin
    Route::prefix('user-profiles/{user}/items')->name('user-profiles.items.')->group(function () {
        Route::get('/create',        [ProfileItemController::class, 'create'])->name('create');
        Route::post('/',             [ProfileItemController::class, 'store'])->name('store');
        Route::get('/{item}/edit',   [ProfileItemController::class, 'edit'])->name('edit');
        Route::put('/{item}',        [ProfileItemController::class, 'update'])->name('update');
        Route::delete('/{item}',     [ProfileItemController::class, 'destroy'])->name('destroy');
    });

    // ========== MÉDIATHÈQUE ==========
    Route::get('media-api',            [MediaController::class, 'api'])->name('media.api');
    Route::get('media-categories-api', [MediaController::class, 'categoriesApi'])->name('media.categories.api');
    Route::post('media/bulk-action',   [MediaController::class, 'bulkAction'])->name('media.bulk-action');
    Route::get('media',                [MediaController::class, 'index'])->name('media.index');
    Route::post('media',               [MediaController::class, 'store'])->name('media.store');
    Route::get('media/{media}',        [MediaController::class, 'show'])->name('media.show');
    Route::put('media/{media}',        [MediaController::class, 'update'])->name('media.update');
    Route::delete('media/{media}',     [MediaController::class, 'destroy'])->name('media.destroy');
    Route::get('media-categories',               [MediaController::class, 'categories'])->name('media.categories');
    Route::post('media-categories',              [MediaController::class, 'storeCategory'])->name('media.categories.store');
    Route::delete('media-categories/{category}', [MediaController::class, 'destroyCategory'])->name('media.categories.destroy');

    // ========== BIBLIOTHÈQUE VIDÉO ==========
    Route::prefix('video-library')->name('video-library.')->group(function () {
        Route::post('browse',        [VideoLibraryController::class, 'browse'])->name('browse');
        Route::post('import',        [VideoLibraryController::class, 'import'])->name('import');
        Route::post('upload',        [VideoLibraryController::class, 'upload'])->name('upload');
        Route::post('create-folder', [VideoLibraryController::class, 'createFolder'])->name('create-folder');
        Route::delete('delete-file', [VideoLibraryController::class, 'deleteFile'])->name('delete-file');
    });

    // ========== VIDÉOS ==========
    Route::resource('video-categories', VideoCategoryController::class)
         ->parameters(['video-categories' => 'videoCategory']);
    Route::post('videos/fetch-metadata', [VideoController::class, 'fetchMetadata'])->name('videos.fetch-metadata');
    Route::resource('videos', VideoController::class);

    // ========== TÉLÉCHARGEMENTS ==========
    Route::resource('download-categories', DownloadCategoryController::class);
    Route::get('download-categories-stats', [DownloadCategoryController::class, 'stats'])->name('download-categories.stats');
    Route::post('downloadables/{downloadable}/duplicate', [DownloadableController::class, 'duplicate'])->name('downloadables.duplicate');
    Route::get('downloadables-stats',        [DownloadableController::class, 'stats'])->name('downloadables.stats');
    Route::post('downloadables/bulk-action', [DownloadableController::class, 'bulkAction'])->name('downloadables.bulk-action');
    Route::resource('downloadables', DownloadableController::class);

    // ========== FICHIERS EBOOK (fichiers liés aux téléchargements, stockés hors du dossier public) ==========
    Route::get('ebook-files/api/files', [\App\Http\Controllers\EbookFileController::class, 'api'])->name('ebook-files.api');
    Route::post('ebook-files/bulk-action', [\App\Http\Controllers\EbookFileController::class, 'bulkAction'])->name('ebook-files.bulk-action');
    Route::resource('ebook-files', \App\Http\Controllers\EbookFileController::class)
        ->only(['index', 'store', 'show', 'update', 'destroy'])
        ->parameters(['ebook-files' => 'ebookFile']);

    // ========== FICHES ==========
    Route::post('fiches/bulk-action',            [FicheController::class, 'bulkAction'])->name('fiches.bulk-action');
    Route::post('fiches/bulk-assign-categories', [FicheController::class, 'bulkAssignCategories'])->name('fiches.bulk-assign-categories');
    Route::resource('fiches', FicheController::class)->parameters(['fiches' => 'fiche']);
    Route::resource('fiches-categories', FichesCategoryController::class);
    Route::get('fiches-sous-categories/api/by-category', [FichesSousCategoryController::class, 'apiByCategory'])
         ->name('fiches-sous-categories.api.by-category');
    Route::resource('fiches-sous-categories', FichesSousCategoryController::class);

    // ========== SITEMAP ==========
    Route::prefix('sitemap')->name('sitemap.')->group(function () {
        Route::get('/',                     [SitemapController::class, 'index'])->name('index');
        Route::post('/discover',            [SitemapController::class, 'discover'])->name('discover');
        Route::post('/generate',            [SitemapController::class, 'generate'])->name('generate');
        Route::post('/store',               [SitemapController::class, 'store'])->name('store');
        Route::patch('/{sitemapUrl}',       [SitemapController::class, 'update'])->name('update');
        Route::post('/bulk-approve',        [SitemapController::class, 'bulkApprove'])->name('bulk-approve');
        Route::post('/{sitemapUrl}/toggle', [SitemapController::class, 'toggleApproval'])->name('toggle');
        Route::delete('/{sitemapUrl}',      [SitemapController::class, 'destroy'])->name('destroy');
        Route::post('/clean',               [SitemapController::class, 'clean'])->name('clean');
    });

    // ========== GALERIES PHOTO ==========
    Route::post('photo-galleries/bulk-action', [PhotoGalleryController::class, 'bulkAction'])
         ->name('photo-galleries.bulk-action');
    Route::post('photo-galleries/{photoGallery}/duplicate', [PhotoGalleryController::class, 'duplicate'])
         ->name('photo-galleries.duplicate');
    Route::resource('photo-galleries', PhotoGalleryController::class)
         ->parameters(['photo-galleries' => 'photoGallery']);

    // ========== OÙ NAGER (SwimSpot) ==========
    Route::get('swimspot/import',  [\App\Http\Controllers\Admin\SwimSpots\SwimSpotImportController::class, 'show'])->name('swimspots.import.show');
    Route::post('swimspot/import/apercu', [\App\Http\Controllers\Admin\SwimSpots\SwimSpotImportController::class, 'preview'])->middleware('throttle:10,1')->name('swimspots.import.preview');
    Route::post('swimspot/import', [\App\Http\Controllers\Admin\SwimSpots\SwimSpotImportController::class, 'store'])->name('swimspots.import.store');
    Route::post('swimspot/{swimspot}/publication', [\App\Http\Controllers\Admin\SwimSpots\SwimSpotController::class, 'toggle'])->name('swimspots.toggle');
    Route::resource('swimspot', \App\Http\Controllers\Admin\SwimSpots\SwimSpotController::class)
         ->except('show')->names('swimspots')->parameters(['swimspot' => 'swimspot']);

    // ========== ARCHITECTURE SPATIALE (ancien module Installations, remplacé par « Où nager ») ==========
    Route::resource('services',   ServiceController::class);
    Route::resource('structures', StructureController::class);
    Route::resource('espaces',    EspaceController::class);
    Route::resource('zones',      ZoneController::class);

    // ========== PLANNING (routes admin.planning.*) ==========
    require __DIR__.'/planning.php';

    // ========== ADHÉRENTS (routes admin.members.*) ==========
    require __DIR__.'/members.php';

    // Messagerie (conversations privées avec un utilisateur, envois groupés)
    require __DIR__.'/messages.php';

    // Planning → Nageurs → ajout depuis les licences FFN (admin uniquement : données personnelles)
    Route::get('planning/nageurs/depuis-licences', [\App\Http\Controllers\Admin\Planning\SwimmerFromLicenseController::class, 'index'])
        ->name('planning.swimmers.from-licenses');
    Route::post('planning/nageurs/depuis-licences', [\App\Http\Controllers\Admin\Planning\SwimmerFromLicenseController::class, 'store'])
        ->name('planning.swimmers.from-licenses.store');

    // ========== COMPÉTITIONS (routes admin.competitions.*) ==========
    require __DIR__.'/competitions.php';
    // Frais et bilan d'une compétition (administrateurs seulement ; lu par le comité directeur)
    Route::get('competitions/{competition}/frais-et-bilan', [\App\Http\Controllers\Admin\Competitions\CompetitionFeeController::class, 'edit'])
        ->name('competitions.fees.edit');
    Route::put('competitions/{competition}/frais-et-bilan', [\App\Http\Controllers\Admin\Competitions\CompetitionFeeController::class, 'update'])
        ->name('competitions.fees.update');

    // ========== GRILLES DE QUALIFICATION (admin uniquement, routes admin.qualifications.*) ==========
    Route::controller(\App\Http\Controllers\Admin\Qualifications\QualificationGridController::class)
        ->prefix('grilles-qualification')
        ->name('qualifications.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/creer', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{grid}', 'edit')->whereNumber('grid')->name('edit');
            Route::put('/{grid}', 'update')->whereNumber('grid')->name('update');
            Route::delete('/{grid}', 'destroy')->whereNumber('grid')->name('destroy');
            Route::post('/{grid}/dupliquer', 'duplicate')->whereNumber('grid')->name('duplicate');
            Route::get('/{grid}/temps', 'times')->whereNumber('grid')->name('times');
            Route::put('/{grid}/temps', 'updateTimes')->whereNumber('grid')->name('times.update');
            Route::get('/{grid}/importer', 'import')->whereNumber('grid')->name('import');
            Route::post('/{grid}/importer', 'importStore')->whereNumber('grid')->name('import.store');
        });

    // ========== PARTENAIRES (routes admin.partners.*) ==========
    require __DIR__.'/partners.php';

    // ========== BOUTIQUE VITRINE (admin uniquement, routes admin.shop.*) ==========
    require __DIR__.'/shop.php';

    // ========== L'ÉQUIPE DU CLUB (admin uniquement, routes admin.team.*) ==========
    require __DIR__.'/team.php';

    // ========== LIENS UTILES (admin uniquement, routes admin.links.*) ==========
    require __DIR__.'/links.php';

    // ========== LICENCES FFN — import extraNat (admin uniquement, routes admin.ffn-licenses.*) ==========
    require __DIR__.'/ffn-licenses.php';

    // RH coachs : coachs suivis et taux du club (administrateurs uniquement)
    Route::prefix('rh-coachs')->name('coach-hr.')->controller(\App\Http\Controllers\Admin\CoachHrAdminController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::delete('/{user}', 'destroy')->name('destroy');
        Route::put('/taux', 'rates')->name('rates');
        Route::post('/forfaits', 'storePackage')->name('packages.store');
        Route::put('/forfaits/{package}', 'updatePackage')->name('packages.update');
        Route::delete('/forfaits/{package}', 'destroyPackage')->name('packages.destroy');
    });

    // RH coachs : simulations de saison des heures d'un coach (administrateurs ; lues par le comité « Accès RH »)
    Route::prefix('rh-coachs/simulations')->name('coach-hr.simulations.')->controller(\App\Http\Controllers\Admin\CoachHrSimulationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nouvelle', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{simulation}', 'show')->whereNumber('simulation')->name('show');
        Route::get('/{simulation}/modifier', 'edit')->whereNumber('simulation')->name('edit');
        Route::put('/{simulation}', 'update')->whereNumber('simulation')->name('update');
        Route::put('/{simulation}/semaines', 'weeks')->whereNumber('simulation')->name('weeks');
        Route::post('/{simulation}/dupliquer', 'duplicate')->whereNumber('simulation')->name('duplicate');
        Route::delete('/{simulation}', 'destroy')->whereNumber('simulation')->name('destroy');
    });

    // Comité directeur : accès aux bilans (administrateurs uniquement)
    Route::prefix('comite-directeur')->name('committee.')->controller(\App\Http\Controllers\Admin\CommitteeMemberController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::patch('{member}', 'update')->name('update');
        Route::delete('{member}', 'destroy')->name('destroy');
    });

    // Ranking du club : import extraNat, saisons, nageurs masqués (administrateurs uniquement)
    Route::prefix('ranking-club')->name('club-rankings.')->controller(\App\Http\Controllers\Admin\ClubRankingController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('importer', 'create')->name('create');
        Route::post('importer', 'store')->middleware('throttle:30,1')->name('store');
        Route::delete('saison', 'destroy')->name('destroy');
        Route::post('performances', 'syncPerformances')->middleware('throttle:10,1')->name('sync-performances');
        Route::patch('nageur', 'visibility')->name('visibility');
        Route::get('fiche', 'editProfile')->name('profile.edit');
        Route::post('fiche', 'updateProfile')->middleware('throttle:30,1')->name('profile.update');
        Route::put('lien-general', 'updateLink')->name('link');
    });
});

// =============================================================================
// ESPACE ÉDITEUR
// =============================================================================

Route::middleware(['auth', 'verified', 'can:access-editor'])->prefix('editor')->name('editor.')->group(function () {

    // ========== DASHBOARD ==========
    Route::get('/dashboard', [EditorDashboardController::class, 'index'])->name('dashboard');

    // ========== API MÉDIAS ==========
    Route::get('media-api',            [MediaController::class, 'api'])->name('media.api');
    Route::get('media-categories-api', [MediaController::class, 'categoriesApi'])->name('media.categories.api');

    // ========== POSTS ==========
    Route::post('posts/{post}/submit-validation', [EditorPostController::class, 'submitForValidation'])
         ->name('posts.submit-validation');
    Route::resource('posts', EditorPostController::class);

    // ========== FICHES ==========
    Route::resource('fiches', EditorFicheController::class)
         ->parameters(['fiches' => 'fiche']);
    Route::get('fiches-sous-categories/api/by-category', [FichesSousCategoryController::class, 'apiByCategory'])
         ->name('fiches-sous-categories.api.by-category');

    // ========== VIDÉOS ==========
    Route::post('videos/fetch-metadata', [VideoController::class, 'fetchMetadata'])
         ->name('videos.fetch-metadata');
    Route::resource('videos', EditorVideoController::class)
         ->parameters(['videos' => 'video']);

    // ========== PAGES ==========
    Route::post('pages/bulk-assign-categories', [EditorPageController::class, 'bulkAssignCategories'])
         ->name('pages.bulk-assign-categories');
    Route::resource('pages', EditorPageController::class)
         ->parameters(['pages' => 'page']);

    // ========== GALERIES PHOTOS ==========
    Route::post('photo-galleries/{photoGallery}/duplicate', [EditorPhotoGalleryController::class, 'duplicate'])
         ->name('photo-galleries.duplicate');
    Route::post('photo-galleries/bulk-action', [EditorPhotoGalleryController::class, 'bulkAction'])
         ->name('photo-galleries.bulk-action');
    Route::resource('photo-galleries', EditorPhotoGalleryController::class)
         ->parameters(['photo-galleries' => 'photoGallery']);

    // ========== MÉDIAS ==========
    Route::prefix('media')->name('media.')->group(function () {
        Route::get('/',           [EditorMediaController::class, 'index'])->name('index');
        Route::post('/',          [EditorMediaController::class, 'store'])->name('store');
        Route::get('/{media}',    [EditorMediaController::class, 'show'])->name('show');
        Route::put('/{media}',    [EditorMediaController::class, 'update'])->name('update');
        Route::delete('/{media}', [EditorMediaController::class, 'destroy'])->name('destroy');
    });

    // ========== STATISTIQUES ÉDITEUR ==========
    Route::get('/stats', [EditorStatsController::class, 'index'])->name('stats');

    // ========== PLANNING (routes editor.planning.*) ==========
    require __DIR__.'/planning.php';

    // ========== ADHÉRENTS (routes editor.members.*) ==========
    require __DIR__.'/members.php';

    // Messagerie (conversations privées avec un utilisateur, envois groupés)
    require __DIR__.'/messages.php';

    // ========== COMPÉTITIONS (routes editor.competitions.*) ==========
    require __DIR__.'/competitions.php';

    // ========== PARTENAIRES (routes editor.partners.*) ==========
    require __DIR__.'/partners.php';
});

// =============================================================================
// ESPACE COACHS (coachs et administrateurs)
// =============================================================================
// Messagerie : lien des e-mails (ouvre la conversation dans le bon espace) et pièces jointes protégées
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/messagerie/ouvrir/{conversation}', [\App\Http\Controllers\Messages\MessageLinkController::class, 'open'])->whereNumber('conversation')->name('messages.open');
    Route::get('/messagerie/piece-jointe/{message}', [\App\Http\Controllers\Messages\MessageLinkController::class, 'attachment'])->whereNumber('message')->name('messages.attachment');
});

require __DIR__.'/coach.php';
