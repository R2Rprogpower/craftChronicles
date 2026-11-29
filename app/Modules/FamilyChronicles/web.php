<?php

declare(strict_types=1);

use App\Modules\FamilyChronicles\Http\Controllers\FamilyBiographyController;
use App\Modules\FamilyChronicles\Http\Controllers\FamilyChroniclesController;
use App\Modules\FamilyChronicles\Http\Controllers\FamilyResearchController;
use Illuminate\Support\Facades\Route;

Route::prefix('family-chronicles')
    ->middleware('auth')
    ->name('family-chronicles.')
    ->group(function (): void {
        Route::get('/', [FamilyChroniclesController::class, 'index'])->name('index');
        Route::get('/state', [FamilyChroniclesController::class, 'state'])->name('state');
        Route::post('/people', [FamilyChroniclesController::class, 'storePerson'])->name('people.store');
        Route::patch('/people/{person}', [FamilyChroniclesController::class, 'updatePerson'])->name('people.update');
        Route::get('/people/{person}/biography', [FamilyBiographyController::class, 'show'])->name('people.biography');
        Route::get('/people/{person}/exports/json', [FamilyBiographyController::class, 'exportJson'])->name('people.exports.json');
        Route::get('/people/{person}/exports/gedcom', [FamilyBiographyController::class, 'exportGedcom'])->name('people.exports.gedcom');
        Route::post('/people/{person}/relatives', [FamilyChroniclesController::class, 'storeRelative'])->name('relatives.store');
        Route::delete('/relatives/{relative}', [FamilyChroniclesController::class, 'destroyRelative'])->name('relatives.destroy');
        Route::get('/graph', [FamilyChroniclesController::class, 'graph'])->name('graph');
        Route::post('/people/{person}/relationships', [FamilyChroniclesController::class, 'storeRelationship'])->name('relationships.store');
        Route::patch('/relationships/{relationship}', [FamilyChroniclesController::class, 'updateRelationship'])->name('relationships.update');
        Route::delete('/relationships/{relationship}', [FamilyChroniclesController::class, 'destroyRelationship'])->name('relationships.destroy');
        Route::get('/research', [FamilyResearchController::class, 'index'])->name('research.index');
        Route::post('/events', [FamilyResearchController::class, 'storeEvent'])->name('events.store');
        Route::patch('/events/{event}', [FamilyResearchController::class, 'updateEvent'])->name('events.update');
        Route::delete('/events/{event}', [FamilyResearchController::class, 'destroyEvent'])->name('events.destroy');
        Route::post('/claims', [FamilyResearchController::class, 'storeClaim'])->name('claims.store');
        Route::patch('/claims/{claim}', [FamilyResearchController::class, 'updateClaim'])->name('claims.update');
        Route::delete('/claims/{claim}', [FamilyResearchController::class, 'destroyClaim'])->name('claims.destroy');
        Route::post('/events/{event}/attachments/{attachment}', [FamilyResearchController::class, 'attachEvidence'])->name('events.attachments.store');
        Route::delete('/events/{event}/attachments/{attachment}', [FamilyResearchController::class, 'detachEvidence'])->name('events.attachments.destroy');
        Route::post('/answers', [FamilyChroniclesController::class, 'storeAnswer'])->name('answers.store');
        Route::post('/answers/{answer}/attachments', [FamilyChroniclesController::class, 'storeAttachment'])->name('attachments.store');
        Route::patch('/attachments/{attachment}', [FamilyChroniclesController::class, 'updateAttachment'])->name('attachments.update');
        Route::delete('/attachments/{attachment}', [FamilyChroniclesController::class, 'destroyAttachment'])->name('attachments.destroy');
        Route::get('/attachments/{attachment}', [FamilyChroniclesController::class, 'downloadAttachment'])->name('attachments.download');
    });
