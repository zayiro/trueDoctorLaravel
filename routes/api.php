<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\WhatsAppWebhookController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::middleware('api.rate.limit')->group(function () {
    Route::middleware('api.validate.key')->group(function () {
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('api.appointments.store');
        Route::get('/get-slots', [AppointmentController::class, 'getSlots'])->name('api.slots.index');
        Route::put('/appointments/{id}/cancel', [AppointmentController::class, 'cancel'])->name('api.appointments.cancel');
    });
});

// Endpoint público o privado para ver los horarios disponibles
//Route::get('/get-slots', [AppointmentController::class, 'getSlots'])->name('api.slots.index');

// Endpoint para guardar la cita (Se recomienda envolverlo en auth:sanctum si requiere token)
//Route::post('/appointments', [AppointmentController::class, 'store'])->name('api.appointments.store');

// Ruta pública o protegida por token para la cancelación de citas externas
//Route::put('/appointments/{id}/cancel', [AppointmentController::class, 'cancel'])->name('api.appointments.cancel');

// zoom-limpio: los avisos de Zoom entran solo por /webhooks/video/{provider}
Route::any('/webhooks/video/{provider}', [\App\Http\Controllers\Api\VideoWebhookController::class, 'handle']);
Route::get('/appointments/{id}/status', [AppointmentController::class, 'getStatus']);

Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify']);
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle']);
