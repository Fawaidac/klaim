<?php

use App\Http\Controllers\MonitoringKlaimController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MonitoringKlaimController::class, 'index'])->name('klaim.index');

Route::prefix('klaim')->name('klaim.')->group(function () {
    Route::get('/data', [MonitoringKlaimController::class, 'data'])->name('data');
    Route::get('/units', [MonitoringKlaimController::class, 'units'])->name('units');
    Route::get('/export-excel', [MonitoringKlaimController::class, 'exportExcel'])->name('export-excel');
});

Route::post('/api/klaim/diagnosa-ai', [MonitoringKlaimController::class, 'diagnosaAi'])->name('klaim.diagnosa-ai');
