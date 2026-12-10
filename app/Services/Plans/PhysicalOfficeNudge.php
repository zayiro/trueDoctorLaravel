<?php

namespace App\Services\Plans;

use App\Models\User;

/**
 * Recordatorio para el médico cuyo plan incluye consultorio físico pero aún no creó ninguna sede presencial.
 *
 * Una sola regla, una sola fuente de textos. El tope sale de plans.max_addresses (PlanRules::ownerPlan):
 * no hay nombres de plan escritos aquí. Lo consumen las vistas por el componente <x-physical-office-nudge />.
 */
class PhysicalOfficeNudge
{
    public function __construct(private readonly PlanRules $rules, private readonly AddressQuota $quota)
    {
    }

    /**
     * @param  array|null $context  session('doctor_context'): dentro del espacio de una clínica no se pide el consultorio particular.
     * @return array{title:string, text:string, label:string, url:string}|null
     */
    public function for(?User $user, ?array $context = null): ?array
    {
        if (!$user || $user->role !== 'doctor' || ($context['type'] ?? 'particular') !== 'particular') {
            return null;
        }

        $doctor = $this->rules->doctorOf($user);
        if (!$doctor) {
            return null;
        }

        // Cualquier sede presencial propia (activa o no) basta: si la desactivó, fue decisión suya.
        $q = $this->quota->forDoctor($doctor);
        if ($q['limit'] <= 0 || $q['used'] > 0) {
            return null;
        }
        $plan = $q['plan'];
        $limit = $q['limit'];

        return [
            'title' => 'Configura tu consultorio físico',
            'text'  => "Tu {$plan->name} incluye consultorio físico (hasta {$limit} " . ($limit === 1 ? 'sede' : 'sedes') . '). Agrégalo para que los pacientes puedan reservar citas presenciales contigo.',
            'label' => 'Agregar consultorio',
            'url'   => route('partner.addresses.create'),
        ];
    }
}
