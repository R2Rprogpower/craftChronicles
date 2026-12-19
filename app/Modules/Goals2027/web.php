<?php

declare(strict_types=1);

use App\Modules\Goals2027\Http\Controllers\Goals2027Controller;
use App\Modules\MovieTierList\Http\Middleware\EnsureMovieTierListEditorIp;
use Illuminate\Support\Facades\Route;

Route::get('/goals-2027', [Goals2027Controller::class, 'show'])->name('goals-2027.show');

Route::middleware(EnsureMovieTierListEditorIp::class)->group(function (): void {
    Route::put('/goals-2027', [Goals2027Controller::class, 'update'])->name('goals-2027.update');
    Route::post('/goals-2027/attachments', [Goals2027Controller::class, 'upload'])->name('goals-2027.attachments.upload');
    Route::get('/goals-2027/export', [Goals2027Controller::class, 'export'])->name('goals-2027.export');
    Route::post('/goals-2027/import', [Goals2027Controller::class, 'import'])->name('goals-2027.import');
});
