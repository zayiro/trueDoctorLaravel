<?php

use App\Http\Controllers\AccountDataExportController;
use Illuminate\Support\Facades\Route;

/*
 * «Descargar mis datos»: el usuario autenticado (y con su contraseña) descarga una copia de su información.
 * Se carga desde routes/web.php.
 */
Route::middleware(['auth'])->post('/account/data-export', [AccountDataExportController::class, 'download'])
    ->middleware('throttle:3,10')->name('account.data.export');
