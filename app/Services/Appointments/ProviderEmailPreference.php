<?php

declare(strict_types=1);

namespace App\Services\Appointments;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;

/**
 * ¿El médico o la clínica quiere recibir por correo los avisos de sus citas?
 *
 * Es la ÚNICA fuente de la verdad de ese interruptor («Notificaciones» en Configuración de la consulta, columna
 * `email_notifications`). Lo consultan los envíos de avisos de citas al profesional: cita nueva, cancelación,
 * reagendamiento y cambio de médico. No aplica a los correos del paciente ni a los de la cuenta (pagos, plan,
 * seguridad, validaciones), ni a la campana dentro de la plataforma.
 *
 * Si no hay ajustes guardados, o el valor está vacío, se avisa (comportamiento de siempre).
 */
final class ProviderEmailPreference
{
    public static function forDoctor(?Doctor $doctor): bool
    {
        return self::read($doctor?->settings);
    }

    public static function forClinic(?Clinic $clinic): bool
    {
        return self::read($clinic?->settings);
    }

    /** Quien recibe el aviso de una cita: la clínica si la cita es de una clínica; si no, el médico. */
    public static function forAppointmentProvider(Appointment $appointment): bool
    {
        if ($appointment->clinic_id && $appointment->clinic) {
            return self::forClinic($appointment->clinic);
        }

        return self::forDoctor($appointment->doctor);
    }

    private static function read(?object $settings): bool
    {
        $value = $settings?->email_notifications;

        return $value === null ? true : filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
