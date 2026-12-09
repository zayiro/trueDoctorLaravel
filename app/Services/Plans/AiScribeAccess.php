<?php

namespace App\Services\Plans;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\Payments\AppointmentCheckout;
use Illuminate\Support\Facades\DB;

/**
 * Único lugar donde se decide si un médico puede usar el dictado con IA (grabar, transcribir y estructurar la nota).
 *
 * Se permite si se cumplen las CUATRO condiciones:
 *  1. Hay una cita y es del médico.
 *  2. El plan lo incluye. En una cita de clínica paga la CLÍNICA (el médico está APROBADO allí y el plan de ESA clínica lo incluye);
 *     en una cita particular, o si la clínica no lo incluye, el plan PROPIO del médico (plans.ai_scribe_enabled).
 *  3. La cita está pagada EN LÍNEA (AppointmentCheckout::isPaidOnline), salvo que el plan que lo da tenga
 *     plans.ai_scribe_requires_online_payment = 0 (la condición se configura por plan, no en el código).
 *  4. Para EMPEZAR una grabación: la cuenta que lo paga no ha agotado el tope mensual de minutos de su plan
 *     (plans.ai_scribe_monthly_minutes; 0 = sin tope). La cuenta y el mes los define AiScribeQuota.
 *     Subir un audio ya grabado se consulta con $newRecording = false y nunca se rechaza por el tope.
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
    public const QUOTA           = 'quota';

    public function allows(?Doctor $doctor, ?Appointment $appointment = null, bool $newRecording = true): bool
    {
        return $this->decide($doctor, $appointment, $newRecording) === self::OK;
    }

    /** @return string una de las constantes de esta clase */
    public function decide(?Doctor $doctor, ?Appointment $appointment = null, bool $newRecording = true): string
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
        $grant = $this->grantFor($doctor, $appointment);
        if (!$grant) {
            return self::PLAN;
        }
        $requiresPayment = $grant['requires_online_payment'];

        if ($requiresPayment && !AppointmentCheckout::isPaidOnline($appointment)) {
            return self::NOT_PAID_ONLINE;
        }

        if ($newRecording && app(AiScribeQuota::class)->exhausted($grant)) {
            return self::QUOTA;
        }

        return self::OK;
    }

    /**
     * Qué plan da el escriba para esta cita y de quién es el cupo. Cita de clínica: paga la clínica (si el médico está aprobado allí
     * y el plan de la clínica incluye el escriba); si no, o en una cita particular, el plan propio del médico. null si ninguno lo incluye.
     * Es una regla por tipo de cita, no por disponibilidad: quién paga no cambia porque un cupo se agote. Única fuente para decide(),
     * el tope mensual (AiScribeQuota) y el registro de uso.
     *
     * @return array{plan_id:int, account_type:string, account_id:int, requires_online_payment:bool}|null
     */
    public function grantFor(Doctor $doctor, Appointment $appointment): ?array
    {
        // Cita de clínica: paga la clínica.
        $clinicPlan = $this->clinicPlan($doctor, $appointment);
        if ($clinicPlan) {
            return [
                'plan_id' => (int) $clinicPlan->id,
                'account_type' => 'clinic',
                'account_id' => (int) $appointment->clinic_id,
                'requires_online_payment' => (bool) ($clinicPlan->ai_scribe_requires_online_payment ?? true),
            ];
        }

        $ownPlan = $doctor->settings?->plan;
        if ((bool) ($ownPlan?->ai_scribe_enabled)) {
            return [
                'plan_id' => (int) $ownPlan->id,
                'account_type' => 'doctor',
                'account_id' => (int) $doctor->id,
                'requires_online_payment' => (bool) ($ownPlan->ai_scribe_requires_online_payment ?? true),
            ];
        }

        return null;
    }

    /** Texto para el médico (también lo usan los endpoints). */
    public static function message(string $reason): string
    {
        return match ($reason) {
            self::PLAN            => 'Tu plan actual no incluye el asistente de consulta con IA.',
            self::NOT_PAID_ONLINE => 'El escriba está disponible en citas pagadas en línea.',
            self::QUOTA           => 'Se alcanzó el tope mensual de minutos del escriba de tu plan. Se renueva el día 1 del próximo mes; mientras tanto puedes completar la nota con el formulario.',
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
