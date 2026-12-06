<?php

namespace App\Services\Plans;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\Payments\AppointmentCheckout;
use Illuminate\Support\Facades\DB;

/**
 * Único lugar donde se decide si un médico puede usar el dictado con IA (grabar, transcribir y estructurar la nota).
 *
 * Se permite si se cumplen las TRES condiciones:
 *  1. Hay una cita y es del médico.
 *  2. El plan lo incluye: el plan PROPIO del médico (plans.ai_scribe_enabled) o, en una cita de clínica, el médico está
 *     APROBADO en esa clínica y el plan de ESA clínica lo incluye.
 *  3. La cita está pagada EN LÍNEA (AppointmentCheckout::isPaidOnline), salvo que el plan que lo da tenga
 *     plans.ai_scribe_requires_online_payment = 0 (la condición se configura por plan, no en el código).
 *
 * decide() devuelve el motivo exacto (para avisar al médico con las palabras correctas); allows() es solo el sí o no.
 * La sala, la historia clínica y los endpoints del audio consumen esta misma regla: la vista nunca decide por su cuenta.
 *
 * El formulario manual de la nota y la historia clínica NO dependen de esto: siempre están disponibles.
 */
final class AiScribeAccess
{
    public const OK              = 'ok';
    public const NO_DOCTOR       = 'no_doctor';
    public const NO_APPOINTMENT  = 'no_appointment';
    public const PLAN            = 'plan';
    public const NOT_PAID_ONLINE = 'not_paid_online';

    public function allows(?Doctor $doctor, ?Appointment $appointment = null): bool
    {
        return $this->decide($doctor, $appointment) === self::OK;
    }

    /** @return string una de las constantes de esta clase */
    public function decide(?Doctor $doctor, ?Appointment $appointment = null): string
    {
        if (!$doctor) {
            return self::NO_DOCTOR;
        }

        $ownPlan = $doctor->settings?->plan;
        $ownEnabled = (bool) ($ownPlan?->ai_scribe_enabled);

        // Sin cita propia no hay escriba. Si además el plan propio no lo incluye, el motivo útil para el médico es el plan.
        if (!$appointment || (int) $appointment->doctor_id !== (int) $doctor->id) {
            return $ownEnabled ? self::NO_APPOINTMENT : self::PLAN;
        }

        // El plan que da el escriba: el propio del médico o, si no, el de la clínica donde está aprobado.
        if ($ownEnabled) {
            $requiresPayment = (bool) ($ownPlan->ai_scribe_requires_online_payment ?? true);
        } else {
            $clinicPlan = $this->clinicPlan($doctor, $appointment);
            if (!$clinicPlan) {
                return self::PLAN;
            }
            $requiresPayment = (bool) ($clinicPlan->ai_scribe_requires_online_payment ?? true);
        }

        if ($requiresPayment && !AppointmentCheckout::isPaidOnline($appointment)) {
            return self::NOT_PAID_ONLINE;
        }

        return self::OK;
    }

    /** Texto para el médico (también lo usan los endpoints). */
    public static function message(string $reason): string
    {
        return match ($reason) {
            self::PLAN            => 'Tu plan actual no incluye el asistente de consulta con IA.',
            self::NOT_PAID_ONLINE => 'El escriba está disponible en citas pagadas en línea.',
            self::NO_APPOINTMENT  => 'No encontramos la cita de esta consulta. Recarga la página e intenta de nuevo.',
            self::NO_DOCTOR       => 'El escriba es solo para el médico de la consulta.',
            default               => '',
        };
    }

    /** Plan de la clínica de la cita, si el médico está aprobado allí y ese plan incluye el escriba. */
    private function clinicPlan(Doctor $doctor, Appointment $appointment): ?object
    {
        if (!$appointment->clinic_id) {
            return null;
        }

        return DB::table('clinic_doctor as cd')
            ->join('clinic_settings as cs', 'cs.clinic_id', '=', 'cd.clinic_id')
            ->join('plans as p', 'p.id', '=', 'cs.plan_id')
            ->where('cd.doctor_id', $doctor->id)
            ->where('cd.clinic_id', $appointment->clinic_id)
            ->where('cd.status', 'approved')
            ->where('p.ai_scribe_enabled', 1)
            ->select('p.id', 'p.ai_scribe_requires_online_payment')
            ->first();
    }
}
