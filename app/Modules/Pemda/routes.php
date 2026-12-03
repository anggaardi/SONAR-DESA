<?php

declare(strict_types=1);

use App\Modules\Pemda\Http\Controllers\PemdaQueueController;
use App\Modules\Pemda\Http\Controllers\PemdaRecapController;
use App\Modules\Pemda\Http\Controllers\PemdaStandardController;
use Illuminate\Support\Facades\Route;

/*
 * Routes for Pemda (Regency Government): Recap, Price Standards Catalog, and No-Reference Queue.
 * Deliberately does NOT use `village` middleware (DP2); cross-village access goes through RegencyVillages.
 */
Route::middleware(['auth', 'role:pemda'])->prefix('pemda')->name('pemda.')->group(function () {
    Route::get('/', [PemdaRecapController::class, 'index'])->name('recap');
    Route::get('/acuan', [PemdaStandardController::class, 'index'])->name('standards.index');
    Route::get('/tanpa-acuan', [PemdaQueueController::class, 'index'])->name('queue');

    Route::middleware('pemda.write')->group(function () {
        Route::post('/acuan', [PemdaStandardController::class, 'store'])->name('standards.store');
        Route::patch('/acuan/{standard}', [PemdaStandardController::class, 'update'])->name('standards.update');
        Route::delete('/acuan/{standard}', [PemdaStandardController::class, 'destroy'])->name('standards.destroy');
        Route::post('/acuan/salin-tahun', [PemdaStandardController::class, 'copyYear'])->name('standards.copy_year');
    });
});
