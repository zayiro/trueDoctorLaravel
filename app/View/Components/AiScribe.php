<?php

namespace App\View\Components;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\Consents\ConsentService;
use App\Services\Payments\AppointmentCheckout;
use App\Services\Plans\AiScribeAccess;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Escriba con IA como componente: <x-ai-scribe :appointment="$appointment" />.
 *
 * Se puede poner en cualquier vista que tenga una cita. Él solo:
 *  - pregunta a AiScribeAccess si el médico puede usarlo (la vista no repite ninguna condición),
 *  - arma las rutas, el consentimiento y la grabación de esa cita,
 *  - muestra el panel, o el aviso del motivo si no puede (plan o cita sin pago en línea),
 *  - carga el script del escriba una sola vez por página.
 *
 * Requiere en la página el formulario de la nota (el que define window.ODNotes y #evolution-note-form),
 * que es donde el escriba vuelca el resultado.
 *
 * Parámetros:
 *  - card:    envuelve el panel en su propia tarjeta (para vistas donde no hay una).
 *  - context: 'room' (sala de telemedicina) o 'record' (historia clínica de la cita). En 'record' una cita virtual no
 *             muestra nada: su escriba vive en la sala y dos paneles grabando a la vez se pisarían.
 */
class AiScribe extends Component
{
    public string $reason;

    public bool $visible = true;

    /** Cupo mensual de minutos de esta cuenta (null si el plan no lo limita). */
    public ?array $quota = null;

    /** @var array<string, mixed> */
    public array $config = [];

    public function __construct(public Appointment $appointment, public bool $card = false, public string $context = 'room')
    {
        $appointment->loadMissing(['patient', 'service', 'address']);

        $doctor = auth()->check() ? Doctor::where('user_id', auth()->id())->first() : null;
        $this->reason = app(AiScribeAccess::class)->decide($doctor, $appointment);
        $this->quota = $doctor ? app(\App\Services\Plans\AiScribeQuota::class)->forAppointment($doctor, $appointment) : null;

        // Sin médico o sin cita propia no hay nada que decirle (p. ej. un administrador mirando la cita).
        if (in_array($this->reason, [AiScribeAccess::NO_DOCTOR, AiScribeAccess::NO_APPOINTMENT], true)) {
            $this->visible = false;
        }

        if ($context === 'record' && AppointmentCheckout::isVirtual($appointment)) {
            $this->visible = false;
        }

        if ($this->visible && $this->reason === AiScribeAccess::OK) {
            $patient = $appointment->patient;

            $this->config = [
                'patientId'        => (int) $patient->id,
                'appointmentId'    => (int) $appointment->id,
                'uploadUrl'        => route('partner.patients.consultation-audio.upload', $patient->id),
                'statusUrlBase'    => url('partner/consultation-audio'),
                'notifyPendingUrl' => route('partner.patients.consultation-audio.notify-pending', $patient->id),
                'recordingId'      => 'rec_' . $patient->id . '_' . $appointment->id,
                'consentUrl'       => route('partner.patients.consultation-audio.consent', $patient->id),
                'consents'         => [
                    'consultation' => app(ConsentService::class)->has($patient->id, ConsentService::RECORDING_AI, $appointment->id, 'consultation'),
                    'dictation'    => app(ConsentService::class)->has($patient->id, ConsentService::RECORDING_AI, $appointment->id, 'dictation'),
                ],
            ];
        }
    }

    public function shouldRender(): bool
    {
        return $this->visible;
    }

    public function render(): View
    {
        return view('components.ai-scribe');
    }
}
