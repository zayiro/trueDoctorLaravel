<?php

namespace App\Listeners;

use App\Events\AppointmentCancelled;
use App\Mail\AppointmentCancelledMail;
use App\Services\Appointments\ProviderEmailPreference;
use Illuminate\Support\Facades\Mail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Models\ZoomCreationFailure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\Video\VideoRoomService;
use App\Services\Video\RoomFailures;

class SendCancellationEmail implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Instancia del servicio de Zoom.
     */
    protected $rooms;

    /**
     * El número de veces que se puede reintentar el trabajo si falla el servidor de correos.
     */
    public $tries = 3;

    /**
     * El número de segundos que espera la cola antes de reintentar.
     */
    public $backoff = 60;

    /**
     * Create the event listener e inyectar el servicio de Zoom de forma automática.
     */
    public function __construct(VideoRoomService $rooms)
    {
        $this->rooms = $rooms;
    }

    /**
     * Handle the event.
     */
    public function handle(AppointmentCancelled $event): void
    {
        // 1. Forzar la carga de relaciones para evitar consultas N+1 en segundo plano
        // Cargamos al paciente y al doctor con sus respectivos usuarios
        $appointment = $event->appointment->load([
            'doctor.user',
            'patient.user',
            'clinic.user',
            'service',
            'address'
        ]);

        $actor = $event->actor ?? null;

        // Reembolso: toda cancelación de una cita pagada en línea abre un reembolso completo (idempotente).
        // Va antes de los correos para que el del paciente pueda informarlo.
        try {
            app(\App\Services\Payments\RefundService::class)->openForCancelledAppointment($appointment, $actor);
        } catch (\Throwable $e) {
            Log::error('refund.open_failed', ['appointment_id' => $appointment->id, 'error' => $e->getMessage()]);
        }

        // ==========================================
        // FRENTE 1: ELIMINACIÓN DE LA SALA DE VIDEO (VideoRoomService)
        // ==========================================
        if ($appointment->zoom_meeting_id) {
            try {
                if (!$this->rooms->release((string) $appointment->zoom_meeting_id)) {
                    // El proveedor no pudo eliminar la sala: queda la contingencia
                    RoomFailures::record((int) $appointment->id, 'No se pudo eliminar la sala de video desde el listener de cancelación');
                } else {
                    Log::info("Sala de video {$appointment->zoom_meeting_id} eliminada.");
                }
            } catch (\Exception $e) {
                Log::error("Fallo crítico eliminando la sala de video de la cita {$appointment->reference}: " . $e->getMessage());
                RoomFailures::record((int) $appointment->id, $e->getMessage());
            }
        }

        try {
            $sentTo = [];

            // 2. ENVIAR AL DOCTOR
            $doctorEmail = $appointment->doctor?->user?->email;
            if ($doctorEmail && ProviderEmailPreference::forDoctor($appointment->doctor)) {
                Mail::to($doctorEmail)
                    ->send(new AppointmentCancelledMail($appointment, 'partner', $actor));
                $sentTo[] = strtolower($doctorEmail);
            }

            // 3. ENVIAR A LA CLÍNICA (si la cita es de una clínica y su cuenta es distinta a la del médico)
            $clinicEmail = $appointment->clinic_id ? $appointment->clinic?->user?->email : null;
            if ($clinicEmail && !in_array(strtolower($clinicEmail), $sentTo, true) && ProviderEmailPreference::forClinic($appointment->clinic)) {
                Mail::to($clinicEmail)
                    ->send(new AppointmentCancelledMail($appointment, 'partner', $actor, $appointment->clinic->user->name));
                $sentTo[] = strtolower($clinicEmail);
            }

            // 4. ENVIAR AL PACIENTE
            // Accedemos a la relación 'patient', luego a su 'user' y extraemos el 'email'
            if ($appointment->patient?->user?->email) {
                Mail::to($appointment->patient->user->email)
                    ->send(new AppointmentCancelledMail($appointment, 'patient', $actor));
            }

        } catch (\Exception $e) {
            Log::error("Error en cola de envío de correos para la cita {$appointment->reference}: " . $e->getMessage());

            // Lanzamos la excepción para que el motor de colas intente de nuevo según tus propiedades $tries
            throw $e;
        }
    }

    
}
