<?php

use App\Http\Controllers\MonitoringKlaimController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MonitoringKlaimController::class, 'index'])->name('klaim.index');
