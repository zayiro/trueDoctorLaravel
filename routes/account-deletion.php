<?php

use App\Http\Controllers\AccountDeletionRequestController;
use App\Http\Controllers\Admin\AccountDeletionRequestController as AdminAccountDeletionRequestController;
use Illuminate\Support\Facades\Route;

/*
 * Eliminación de cuenta: el usuario pide, el administrador ejecuta. Se carga desde routes/web.php.
 */

Route::middleware(['auth'])->group(function () {
    Route::post('/account/deletion-request', [AccountDeletionRequestController::class, 'store'])
        ->middleware('throttle:5,1')->name('account.deletion.request');
    Route::post('/account/deletion-request/cancel', [AccountDeletionRequestController::class, 'cancel'])
        ->middleware('throttle:10,1')->name('account.deletion.cancel');
});

Route::middleware(['auth', 'role:admin'])->prefix('administrator')->group(function () {
    Route::get('/solicitudes-eliminacion', [AdminAccountDeletionRequestController::class, 'index'])
        ->name('administrator.deletion.index');
    Route::post('/solicitudes-eliminacion/{deletionRequest}/execute', [AdminAccountDeletionRequestController::class, 'execute'])
        ->name('administrator.deletion.execute');
    Route::post('/solicitudes-eliminacion/{deletionRequest}/deactivate', [AdminAccountDeletionRequestController::class, 'deactivate'])
        ->name('administrator.deletion.deactivate');
    Route::post('/solicitudes-eliminacion/{deletionRequest}/close', [AdminAccountDeletionRequestController::class, 'close'])
        ->name('administrator.deletion.close');
});
