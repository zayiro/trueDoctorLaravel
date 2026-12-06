<?php

namespace App\Jobs;

use App\Services\Video\VideoRoomService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Elimina la sala de videollamada de una cita cancelada.
 *
 * Lo despacha AppointmentObserver (con afterCommit) cuando la cita pasa a «cancelled». El observer limpia las columnas de la sala,
 * por eso el job recibe el id de la sala (y el de la cita solo para logs).
 */
class CancelZoomMeetingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public $timeout = 30;

    /** Espera entre reintentos: 10 s tras el primer fallo y 60 s tras el segundo. */
    public $backoff = [10, 60];

    protected string $zoomMeetingId;

    protected ?int $appointmentId = null;

    public function __construct(string|int $zoomMeetingId, ?int $appointmentId = null)
    {
        $this->zoomMeetingId = (string) $zoomMeetingId;
        $this->appointmentId = $appointmentId;
    }

    public function handle(VideoRoomService $rooms): void
    {
        if ($this->zoomMeetingId === '') {
            return;
        }

        // release() es idempotente (una sala que ya no existe cuenta como eliminada): los reintentos son solo por fallos reales
        if (!$rooms->release($this->zoomMeetingId)) {
            throw new Exception("Fallo al eliminar la sala de video {$this->zoomMeetingId} (cita {$this->appointmentId}).");
        }

        Log::info("CancelZoomMeetingJob: sala {$this->zoomMeetingId} eliminada (cita {$this->appointmentId}).");
    }

    /** Se agotaron los reintentos. La cita ya no guarda el id de la sala: este log es el único rastro para eliminarla a mano. */
    public function failed(Throwable $exception): void
    {
        Log::error('CancelZoomMeetingJob: no se pudo eliminar la sala de video tras todos los reintentos. Elimínala manualmente.', [
            'room_id'        => $this->zoomMeetingId,
            'appointment_id' => $this->appointmentId,
            'error'          => $exception->getMessage(),
        ]);
    }
}
