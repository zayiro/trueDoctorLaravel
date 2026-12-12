<?php

declare(strict_types=1);

namespace App\Services\Appointments;

use App\Mail\AppointmentConfirmed;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\MailLimitExceededNotification;
use App\Services\Video\VideoRoomService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Lo que ocurre cuando una cita queda confirmada: sala de Zoom, correos y SMS.
 *
 * Antes vivía en AppointmentController::processPostConfirmation y solo corría cuando el paciente volvía
 * al sitio. Ahora lo llaman tanto el webhook de pagos (en cola) como la página de resultado: es idempotente,
 * así que da igual cuál llegue primero o que lleguen los dos.
 */
class AppointmentFinalizer
{
    public function __construct(private readonly VideoRoomService $rooms)
    {
    }

    /**
     * @return Appointment la cita recargada con las relaciones que usan las vistas.
     */
    public function finalize(Appointment $appointment, ?User $activeUser = null): Appointment
    {
        $appointment->refresh();

        $status = $appointment->status instanceof \BackedEnum ? $appointment->status->value : (string) $appointment->status;

        // Confirmada, o pendiente de aprobación del doctor en una cita que no se paga en línea
        // (comportamiento de siempre: aviso al paciente y al doctor).
        $awaitsApproval = $status === 'pending'
            && $appointment->payment_expires_at === null
            && !\App\Services\Payments\AppointmentCheckout::requiresOnlinePayment($appointment->loadMissing(['service', 'address', 'doctor.settings', 'clinic.settings']));

        if ($status === 'confirmed' || $awaitsApproval) {
            $this->rooms->ensureRoom($appointment);
            $this->sendNotifications($appointment, $activeUser);
        }

        return $appointment->fresh(['doctor.user', 'clinic', 'service', 'address.city', 'patient.user']);
    }

    private function sendNotifications(Appointment $appointment, ?User $activeUser): void
    {
        // Se "reclama" el envío con una actualización atómica: solo un proceso gana, no hay correos duplicados.
        $claimed = Appointment::whereKey($appointment->id)->where('email_sent', false)->update(['email_sent' => true]);

        if (!$claimed) {
            return;
        }

        try {
            $patientEmail = $appointment->patient?->user?->email;
            $doctorEmail = $appointment->doctor?->user?->email;

            if ($patientEmail) {
                Mail::to($patientEmail)->send(new AppointmentConfirmed($appointment, 'patient'));
            }

            if ($doctorEmail && ProviderEmailPreference::forDoctor($appointment->doctor)) {
                Mail::to($doctorEmail)->send(new AppointmentConfirmed($appointment, 'partner'));
            }
        } catch (Throwable $e) {
            Log::error('Error en notificaciones post-confirmación: ' . $e->getMessage(), ['appointment_id' => $appointment->id]);

            try {
                $admins = User::where('role', 'admin')->get();
                Notification::send($admins, new MailLimitExceededNotification($e->getMessage(), $activeUser?->email));
            } catch (Throwable) {
                // silencioso
            }

            // El envío falló: se libera la reserva para que el siguiente intento (página de resultado o cola) lo reintente.
            Appointment::whereKey($appointment->id)->update(['email_sent' => false]);

            return;
        }

        // agenda-sms: confirmación y recordatorios por SMS los maneja una sola clase (textos y tiempos en Administración → SMS de las citas).
        try {
            app(AppointmentSmsReminders::class)->onConfirmed($appointment);
        } catch (Throwable $e) {
            Log::error('ERROR al programar los SMS de la cita', ['appointment_id' => $appointment->id, 'error' => $e->getMessage()]);
        }
    }
}
