<?php

declare(strict_types=1);

use App\Modules\MovieTierList\Http\Controllers\MovieTierListController;
use App\Modules\MovieTierList\Http\Controllers\VvekattMovieTierListController;
use App\Modules\MovieTierList\Http\Middleware\EnsureMovieTierListEditorIp;
use App\Modules\MovieTierList\Http\Middleware\EnsureVvekattMovieTierListEditor;
use Illuminate\Support\Facades\Route;

Route::get('/movies-tier-list', [MovieTierListController::class, 'show'])
    ->name('movies-tier-list.show');

Route::put('/movies-tier-list', [MovieTierListController::class, 'update'])
    ->middleware([EnsureMovieTierListEditorIp::class, 'throttle:30,1'])
    ->name('movies-tier-list.update');

Route::get('/vvekatt-movies', [VvekattMovieTierListController::class, 'show'])
    ->name('vvekatt-movies.show');

Route::post('/vvekatt-movies/editor/register', [VvekattMovieTierListController::class, 'registerEditor'])
    ->middleware('throttle:5,1')
    ->name('vvekatt-movies.editor.register');

Route::post('/vvekatt-movies/editor/login', [VvekattMovieTierListController::class, 'loginEditor'])
    ->middleware('throttle:5,1')
    ->name('vvekatt-movies.editor.login');

Route::post('/vvekatt-movies/editor/logout', [VvekattMovieTierListController::class, 'logoutEditor'])
    ->middleware('throttle:10,1')
    ->name('vvekatt-movies.editor.logout');

Route::get('/vvekatt-movies/reset-editor', [VvekattMovieTierListController::class, 'resetEditor'])
    ->middleware([EnsureMovieTierListEditorIp::class, 'throttle:5,1'])
    ->name('vvekatt-movies.editor.reset');

Route::put('/vvekatt-movies', [VvekattMovieTierListController::class, 'update'])
    ->middleware([EnsureVvekattMovieTierListEditor::class, 'throttle:30,1'])
    ->name('vvekatt-movies.update');
