<?php

namespace App\Listeners;

use App\Events\AppointmentCompleted;
use App\Services\Video\VideoRoomService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * Cierra la sala de videollamada cuando una cita se completa, para que no quede nadie dentro.
 *
 * Laravel lo descubre solo (app/Listeners con handle() tipado): no hay que registrarlo en AppServiceProvider.
 */
class EndZoomMeetingOnAppointmentCompleted implements ShouldQueue
{
    use InteractsWithQueue;

    public $tries = 3;

    public $backoff = 30;

    public function __construct(protected VideoRoomService $rooms)
    {
    }

    public function handle(AppointmentCompleted $event): void
    {
        if (!$event->appointment->zoom_meeting_id) {
            return;
        }

        // close() devuelve false si la sala ya no está en curso; no es un error que merezca reintentos
        $closed = $this->rooms->close($event->appointment);

        Log::info("EndZoomMeetingOnAppointmentCompleted: cita {$event->appointment->id}, sala {$event->appointment->zoom_meeting_id} " . ($closed ? 'cerrada' : 'no estaba en curso'));
    }
}
