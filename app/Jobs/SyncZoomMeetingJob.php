<?php

namespace App\Jobs;

use App\Models\Appointment;
use App\Services\Video\RoomFailures;
use App\Services\Video\VideoRoomService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\MaxAttemptsExceededException;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Ajusta la sala de videollamada cuando la cita cambia de horario. La lógica vive en VideoRoomService::syncSchedule().
 */
class SyncZoomMeetingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Intentos máximos automáticos de la cola si hay fallos de red o del proveedor. */
    public $tries = 3;

    /** Segundos máximos por intento: el proveedor no debe bloquear al worker. */
    public $timeout = 30;

    /** Espera entre reintentos: 5 s tras el primer fallo y 15 s tras el segundo. */
    public $backoff = [5, 15];

    protected $appointmentId;

    public function __construct($appointmentId)
    {
        $this->appointmentId = $appointmentId;
    }

    public function handle(VideoRoomService $rooms)
    {
        $appointment = Appointment::find($this->appointmentId);

        // Si la cita fue borrada entre tanto, salimos limpiamente
        if (!$appointment) {
            return;
        }

        RoomFailures::bump((int) $this->appointmentId);

        try {
            if (!$rooms->syncSchedule($appointment)) {
                throw new Exception('El proveedor de video devolvió una respuesta nula durante el reagendamiento.');
            }

            // Sincronización exitosa: la contingencia queda completada
            RoomFailures::setStatus((int) $this->appointmentId, 'completed', null);
        } catch (Exception $e) {
            RoomFailures::setStatus((int) $this->appointmentId, 'pending', $e->getMessage());
            throw $e;
        }
    }

    /** Se ejecuta si el job falla definitivamente o lo interrumpe el timeout del worker. */
    public function failed(Throwable $exception): void
    {
        $message = $exception instanceof MaxAttemptsExceededException
            ? 'El job superó el tiempo límite de espera (30 s) esperando respuesta del proveedor de video.'
            : $exception->getMessage();

        RoomFailures::setStatus((int) $this->appointmentId, 'failed', $message);
    }
}
