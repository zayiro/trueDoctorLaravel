<?php

namespace App\Services\Plans;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Plan;
use Illuminate\Support\Facades\DB;

/**
 * Única fuente del tope de sedes físicas de un médico o una clínica.
 *
 * - El tope sale de plans.max_addresses (el plan lo da PlanRules, igual que en el resto del sistema).
 * - Solo cuentan las sedes FÍSICAS no eliminadas (activas o no: reactivar una no debe saltarse el tope).
 *   La sede virtual no cuenta, como dice el admin de planes.
 * - Sin plan, el tope es 0: no se puede crear nada.
 *
 * Lo consumen Doctor/Clinic::canAddMoreAddresses(), los controladores de sedes, la vista «Mis sedes»
 * y el recordatorio de consultorio (PhysicalOfficeNudge). No repitas esta cuenta en otro lado.
 */
class AddressQuota
{
    public function __construct(private readonly PlanRules $rules)
    {
    }

    /** @return array{plan:?Plan, limit:int, used:int, remaining:int, can_add:bool} */
    public function forDoctor(Doctor $doctor): array
    {
        $used = DB::table('addresses')
            ->where('doctor_id', $doctor->id)->whereNull('clinic_id')
            ->where('type', 'physical')->whereNull('deleted_at')
            ->count();

        return $this->build($this->rules->currentPlan($doctor), $used);
    }

    /** @return array{plan:?Plan, limit:int, used:int, remaining:int, can_add:bool} */
    public function forClinic(Clinic $clinic): array
    {
        $used = DB::table('addresses')
            ->where('clinic_id', $clinic->id)->whereNull('doctor_id')
            ->where('type', 'physical')->whereNull('deleted_at')
            ->count();

        return $this->build($this->rules->currentClinicPlan((int) $clinic->id), $used);
    }

    /** Mensaje único cuando no se puede crear otra sede. */
    public function deniedMessage(array $quota): string
    {
        $plan = $quota['plan'];
        if (!$plan) {
            return 'No tienes un plan de suscripción asignado. Contacta al administrador.';
        }
        if ($quota['limit'] === 0) {
            return "Las sedes físicas están incluidas en los planes de pago. Mejora tu plan para crearlas (tu {$plan->name} incluye solo la sede virtual).";
        }

        return "Has alcanzado el límite de sedes físicas de tu plan {$plan->name} ({$quota['limit']}).";
    }

    private function build(?Plan $plan, int $used): array
    {
        $limit = $plan ? max(0, (int) $plan->max_addresses) : 0;

        return [
            'plan'      => $plan,
            'limit'     => $limit,
            'used'      => $used,
            'remaining' => max(0, $limit - $used),
            'can_add'   => $used < $limit,
        ];
    }
}
