<?php

/*
|--------------------------------------------------------------------------
| Espace coachs (coachs et administrateurs) — URL /coach/…, routes coach.*
|--------------------------------------------------------------------------
| Planning et compétitions : mêmes contrôleurs que l'admin et l'éditeur
| (fichiers routes/planning.php et routes/competitions.php inclus ici).
*/

use App\Http\Controllers\Coach\AssiduityController;
use App\Http\Controllers\Coach\CoachDashboardController;
use App\Http\Controllers\Coach\CoachDocumentController;
use App\Http\Controllers\Coach\PerformanceController;
use App\Http\Controllers\Coach\PresenceController;
use App\Http\Controllers\Coach\SwimmerNoteController;
use App\Http\Controllers\Coach\SwimRecordController;
use App\Http\Controllers\Coach\TrainingExerciseController;
use App\Http\Controllers\Coach\TrainingListController;
use App\Http\Controllers\Coach\TrainingSessionController;
use App\Http\Controllers\Coach\TrainingTemplateController;
use App\Http\Controllers\Coach\TrainingFeedbackController;
use App\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:access-coach'])->prefix('coach')->name('coach.')->group(function () {
    Route::get('/', fn () => redirect()->route('coach.dashboard'));
    // Comment utiliser l'application : guide simple de l'espace coachs (Première fois, Je veux…, FAQ)
    Route::get('/comment-utiliser-l-application', [\App\Http\Controllers\AppGuideController::class, 'coach'])->name('guide');

    // Mes heures et frais (coachs suivis par le module RH, liste choisie par l'admin)
    Route::controller(\App\Http\Controllers\Coach\CoachHoursController::class)->prefix('mes-heures')->name('hours.')->group(function () {
        Route::get('/', 'week')->name('index');
        Route::post('/heures', 'storeEntry')->name('entries.store');
        Route::put('/heures/{entry}', 'updateEntry')->name('entries.update');
        Route::delete('/heures/{entry}', 'destroyEntry')->name('entries.destroy');
        Route::post('/forfaits', 'storePackage')->name('packages.store');
        Route::get('/frais', 'expenses')->name('expenses.index');
        Route::post('/frais', 'storeExpense')->name('expenses.store');
        Route::put('/frais/{expense}', 'updateExpense')->name('expenses.update');
        Route::delete('/frais/{expense}', 'destroyExpense')->name('expenses.destroy');
        Route::get('/semaine-type', 'template')->name('template');
        Route::post('/semaine-type', 'storeTemplate')->name('template.store');
        Route::delete('/semaine-type/{line}', 'destroyTemplate')->name('template.destroy');
        Route::post('/remplir', 'fillWeek')->name('fill');
        Route::post('/vider', 'clearWeek')->name('clear');
        Route::get('/pdf', 'pdf')->name('pdf');
    });
    // Mes congés : formulaire « Demande de congé » du club (salariés suivis par le module RH)
    Route::controller(\App\Http\Controllers\Coach\LeaveController::class)->prefix('mes-conges')->name('leaves.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
        Route::post('/{leave}/justificatifs', 'addFiles')->whereNumber('leave')->middleware('throttle:20,1')->name('files.store');
        Route::delete('/{leave}', 'destroy')->whereNumber('leave')->name('destroy');
        Route::get('/{leave}/pdf', 'pdf')->whereNumber('leave')->name('pdf');
        Route::get('/{leave}/justificatifs/{file}', 'file')->whereNumber('leave')->scopeBindings()->name('file');
    });
    // Convention collective du sport (CCNS) : page d'information, tous les coachs
    Route::get('/convention-collective', [\App\Http\Controllers\HrInfoController::class, 'coach'])->name('ccns');

    Route::get('/dashboard', CoachDashboardController::class)->name('dashboard');

    // Médiathèque (sélecteur d'images des formulaires)
    Route::get('media-api', [MediaController::class, 'api'])->name('media.api');
    Route::get('media-categories-api', [MediaController::class, 'categoriesApi'])->name('media.categories.api');

    // Planning : créneaux, groupes, nageurs (routes coach.planning.*)
    require __DIR__.'/planning.php';

    // Compétitions et convocations (routes coach.competitions.*)
    require __DIR__.'/competitions.php';

    // Grilles de qualification : liste des nageurs qualifiés (coachs et administrateurs)
    Route::get('qualifies', [\App\Http\Controllers\Coach\QualificationController::class, 'index'])->name('qualifications.index');
    Route::get('qualifies/{grid}', [\App\Http\Controllers\Coach\QualificationController::class, 'show'])->whereNumber('grid')->name('qualifications.show');

    // Documents réservés aux coachs
    Route::get('documents/{document}/telecharger', [CoachDocumentController::class, 'download'])->name('documents.download');
    Route::resource('documents', CoachDocumentController::class)->except(['show']);

    // Séances & entraînements
    // Export (coachs) / import (administrateurs) des bibliothèques, séances et modèles
    Route::controller(\App\Http\Controllers\Coach\TrainingTransferController::class)->prefix('seances/transfert')->name('transfer.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('exercices.csv', 'exportExercises')->name('exercises');
        Route::get('videos.csv', 'exportVideos')->name('videos');
        Route::get('seances.json', 'exportSessions')->name('sessions');
        Route::get('modeles.json', 'exportTemplates')->name('templates');
        Route::get('seance/{training}.json', 'exportSession')->whereNumber('training')->name('session');
        Route::post('{kind}', 'upload')->whereIn('kind', ['exercices', 'videos', 'seances'])->middleware('throttle:20,1')->name('upload');
        Route::get('{kind}/{token}', 'preview')->whereIn('kind', ['exercices', 'videos', 'seances'])->name('preview');
        Route::post('{kind}/{token}', 'confirm')->whereIn('kind', ['exercices', 'videos', 'seances'])->middleware('throttle:20,1')->name('confirm');
    });
    Route::get('seances/tableau', [\App\Http\Controllers\Coach\TrainingTableController::class, 'index'])->name('training.table');
    Route::get('seances/tableau.csv', [\App\Http\Controllers\Coach\TrainingTableController::class, 'csv'])->name('training.table.csv');
    Route::post('seances/tableau', [\App\Http\Controllers\Coach\TrainingTableController::class, 'bulk'])->middleware('throttle:30,1')->name('training.table.bulk');
    Route::get('seances/listes', [TrainingListController::class, 'edit'])->name('training-lists.edit');
    Route::put('seances/listes', [TrainingListController::class, 'update'])->name('training-lists.update');
    Route::get('seances/videos', [\App\Http\Controllers\Coach\VideoExerciseController::class, 'index'])->name('videos.index');
    Route::get('seances/videos-liste', [\App\Http\Controllers\Coach\VideoExerciseController::class, 'options'])->name('videos.options');
    Route::get('seances/videos/{video}', [\App\Http\Controllers\Coach\VideoExerciseController::class, 'show'])->name('videos.show');
    Route::patch('seances/videos/{video}/nageurs', [\App\Http\Controllers\Coach\VideoExerciseController::class, 'swimmers'])->name('videos.swimmers');
    Route::post('seances/videos/{video}/seance', [\App\Http\Controllers\Coach\VideoExerciseController::class, 'addToSession'])->name('videos.add-to-session');
    Route::post('seances/videos/{video}/exercice', [\App\Http\Controllers\Coach\VideoExerciseController::class, 'adopt'])->name('videos.adopt');
    Route::resource('seances/exercices', TrainingExerciseController::class)
        ->parameters(['exercices' => 'exercise'])->names('exercises');
    Route::get('seances/modeles', [TrainingTemplateController::class, 'index'])->name('templates.index');
    Route::get('seances/modeles/{template}', [TrainingTemplateController::class, 'show'])->name('templates.show');
    Route::put('seances/modeles/{template}', [TrainingTemplateController::class, 'update'])->name('templates.update');
    Route::delete('seances/modeles/{template}', [TrainingTemplateController::class, 'destroy'])->name('templates.destroy');
    Route::post('seances/{training}/modele', [TrainingTemplateController::class, 'store'])->name('templates.store');
    Route::get('seances/ressentis', [TrainingFeedbackController::class, 'index'])->name('training.feedback');
    Route::patch('seances/{training}/publication', [TrainingSessionController::class, 'toggle'])->name('training.toggle');
    Route::post('seances/{training}/dupliquer', [TrainingSessionController::class, 'duplicate'])->name('training.duplicate');
    Route::resource('seances', TrainingSessionController::class)->parameters(['seances' => 'training'])->names('training');

    // Suivi des performances
    Route::prefix('performances')->name('performances.')->controller(PerformanceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('saisie', 'create')->name('create');
        // Import depuis extraNat (administrateurs uniquement, vérifié dans le contrôleur)
        Route::get('importer', [\App\Http\Controllers\Coach\PerformanceImportController::class, 'create'])->name('import');
        Route::post('importer', [\App\Http\Controllers\Coach\PerformanceImportController::class, 'store'])->middleware('throttle:30,1')->name('import.store');
        Route::post('saisie', 'store')->name('store');
        Route::get('bilan', 'report')->name('report');
        Route::get('classement', 'ranking')->name('ranking');
        Route::get('analyse', \App\Http\Controllers\Coach\PerformanceAnalysisController::class)->name('analysis');
        Route::get('nageur/{swimmer}', 'swimmer')->name('swimmer');
        Route::get('{performance}/modifier', 'edit')->name('edit');
        Route::put('{performance}', 'update')->name('update');
        Route::delete('{performance}', 'destroy')->name('destroy');
    });

    // Records (club et officiels)
    Route::get('records/synchroniser-ranking', [SwimRecordController::class, 'syncForm'])->name('records.sync-form');
    Route::post('records/synchroniser-ranking', [SwimRecordController::class, 'sync'])->name('records.sync');
    Route::get('records/importer-club', [SwimRecordController::class, 'clubImportForm'])->name('records.club-import-form');
    Route::post('records/importer-club', [SwimRecordController::class, 'clubImport'])->name('records.club-import');
    Route::get('records/importer', [SwimRecordController::class, 'importForm'])->name('records.import-form');
    Route::post('records/importer', [SwimRecordController::class, 'import'])->name('records.import');
    Route::resource('records', SwimRecordController::class)->except(['show'])->parameters(['records' => 'record']);

    // Émargement des séances
    Route::get('emargement', [PresenceController::class, 'index'])->name('presence.index');
    Route::post('emargement/ouvrir', [PresenceController::class, 'open'])->name('presence.open');
    Route::get('emargement/seance-supplementaire', [PresenceController::class, 'create'])->name('presence.create');
    Route::post('emargement/seance-supplementaire', [PresenceController::class, 'store'])->name('presence.store');
    Route::get('emargement/seances/{session}', [PresenceController::class, 'show'])->name('presence.show');
    Route::put('emargement/seances/{session}', [PresenceController::class, 'update'])->name('presence.update');
    Route::post('emargement/seances/{session}/nageur', [PresenceController::class, 'addSwimmer'])->name('presence.add-swimmer');
    Route::delete('emargement/seances/{session}', [PresenceController::class, 'destroy'])->name('presence.destroy');

    // Assiduité
    Route::get('assiduite', [AssiduityController::class, 'index'])->name('assiduity.index');
    Route::get('assiduite/nageur/{swimmer}', [AssiduityController::class, 'swimmer'])->name('assiduity.swimmer');
    Route::put('assiduite/nageur/{swimmer}/jours', [AssiduityController::class, 'days'])->name('assiduity.days');
    Route::get('assiduite/groupe/{group}', [AssiduityController::class, 'group'])->name('assiduity.group');

    // Suivi des nageurs
    Route::get('suivi', [SwimmerNoteController::class, 'index'])->name('notes.index');
    Route::get('suivi/nageur/{swimmer}', [SwimmerNoteController::class, 'show'])->name('notes.show');
    Route::post('suivi/nageur/{swimmer}', [SwimmerNoteController::class, 'store'])->name('notes.store');
    Route::get('suivi/notes/{note}/modifier', [SwimmerNoteController::class, 'edit'])->name('notes.edit');
    Route::put('suivi/notes/{note}', [SwimmerNoteController::class, 'update'])->name('notes.update');
    Route::delete('suivi/notes/{note}', [SwimmerNoteController::class, 'destroy'])->name('notes.destroy');

    // Messagerie (mêmes pages que l'admin et l'éditeur)
    require __DIR__.'/messages.php';
});
