<?php

/*
|--------------------------------------------------------------------------
| Module Compétitions (administration)
|--------------------------------------------------------------------------
| Inclus dans le groupe « admin » (routes admin.competitions.*) et dans le
| groupe « editor » (routes editor.competitions.*) de routes/web.php.
*/

use App\Http\Controllers\Admin\Competitions\CompetitionController;
use App\Http\Controllers\Admin\Competitions\CompetitionEntryController;
use App\Http\Controllers\Admin\Competitions\CompetitionProgramController;
use App\Http\Controllers\Admin\Competitions\CompetitionResultController;
use App\Http\Controllers\Admin\Competitions\CompetitionTravelController;
use App\Http\Controllers\Admin\Competitions\SwimEventController;
use Illuminate\Support\Facades\Route;

// Référentiel des épreuves (25 m, 50 NL, Divers, relais 10×50…) : ajouter, renommer, désactiver
Route::controller(SwimEventController::class)
    ->prefix('competitions-epreuves')
    ->name('competitions.events.')
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{event}', 'update')->whereNumber('event')->name('update');
        Route::delete('/{event}', 'destroy')->whereNumber('event')->name('destroy');
    });

Route::post('competitions/{competition}/dupliquer', [CompetitionController::class, 'duplicate'])
    ->name('competitions.duplicate');

// Programme structuré : grille des épreuves par réunion (Dames / Messieurs, séries, finales A, B, C)
Route::controller(CompetitionProgramController::class)
    ->prefix('competitions/{competition}/programme')
    ->name('competitions.program.')
    ->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
        Route::patch('/reunions/{session}/ordre', 'reorder')->whereNumber('session')->name('reorder');
    });

// V2 — Convocations, réponses des familles, covoiturage et engagements
Route::controller(CompetitionEntryController::class)
    ->prefix('competitions/{competition}/convocations')
    ->name('competitions.entries.')
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::patch('/statuts', 'updateStatuses')->name('statuses');
        Route::post('/prevenir', 'notify')->name('notify');
        Route::get('/export.csv', 'export')->name('export');
        Route::get('/{attendance}', 'edit')->whereNumber('attendance')->name('edit');
        Route::put('/{attendance}', 'update')->whereNumber('attendance')->name('update');
        Route::delete('/{attendance}', 'destroy')->whereNumber('attendance')->name('destroy');
    });

// Déplacement et covoiturage : récapitulatif, placement dans les voitures, PDF du jour J
Route::controller(CompetitionTravelController::class)
    ->prefix('competitions/{competition}/deplacement')
    ->name('competitions.travel.')
    ->group(function () {
        Route::get('/', 'show')->name('show');
        Route::get('/pdf', 'pdf')->name('pdf');
        Route::post('/voitures', 'storeRide')->name('rides.store');
        Route::delete('/voitures/{ride}', 'destroyRide')->whereNumber('ride')->name('rides.destroy');
    });

Route::resource('competitions', CompetitionController::class)->except(['show']);

// Résultats du club (liveFFN : copier-coller ou lien) — admin et coachs (refusé aux éditeurs dans le contrôleur)
Route::controller(CompetitionResultController::class)
    ->prefix('competitions/{competition}/resultats')
    ->name('competitions.results.')
    ->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/', 'preview')->middleware('throttle:20,1')->name('preview');
        Route::delete('/', 'destroy')->name('destroy');
    });
