<?php

namespace App\Services;

use App\Models\Appointment;
use App\Services\Appointments\AppointmentCancellationService;

/**
 * Reglas de cancelación/modificación de citas.
 * La disponibilidad de turnos NO vive aquí: la calcula únicamente App\Services\Availability\AvailabilityResolver.
 * El plazo y la política del paciente tampoco: viven en AppointmentCancellationService::patientWindowError().
 */
class AppointmentService
{
    /**
     * Valida si una cita específica se puede cancelar o reprogramar con las reglas del paciente
     * (la usa la API de cancelación). Misma ventana que «Mis citas»: una sola definición.
     */
    public function checkIfCanModify($appointmentId)
    {
        $appointment = Appointment::with(['doctor.settings', 'clinic.settings'])->find($appointmentId);

        if (!$appointment) {
            return ['allowed' => false, 'message' => 'La cita solicitada no existe en la base de datos.'];
        }

        $statusValue = $appointment->status instanceof \BackedEnum ? $appointment->status->value : (string) $appointment->status;

        if (in_array($statusValue, ['cancelled', 'completed'], true)) {
            return ['allowed' => false, 'message' => "No se puede modificar una cita con estado '{$statusValue}'."];
        }

        $error = app(AppointmentCancellationService::class)->patientWindowError($appointment);

        if ($error !== null) {
            return ['allowed' => false, 'message' => $error];
        }

        return ['allowed' => true, 'message' => 'Modificación permitida por el sistema de políticas.'];
    }
}
