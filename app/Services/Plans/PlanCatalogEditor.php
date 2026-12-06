<?php

namespace App\Services\Plans;

use App\Models\Plan;
use App\Support\PlanFields;
use Illuminate\Support\Facades\Log;

/**
 * Aplica los cambios que el administrador hace a un plan desde el panel. Un solo lugar para las reglas
 * que protegen a los planes de los que depende el resto del sistema (el gratuito es el destino cuando un plan vence).
 */
final class PlanCatalogEditor
{
    /**
     * @param  array<string, mixed>  $data  valores ya validados con PlanFields::rules()
     * @return array{ok:bool, errors:array<string,string>, changes:array<string,array{de:mixed,a:mixed}>}
     */
    public function apply(Plan $plan, array $data, ?int $adminId = null): array
    {
        // Solo los campos del panel: slug, plan y applicable_role nunca se tocan desde aquí.
        $data = array_intersect_key($data, array_flip(PlanFields::keys()));
        foreach (PlanFields::booleanKeys() as $k) {
            $data[$k] = (bool) ($data[$k] ?? false);
        }

        $wasFree = (float) $plan->price <= 0;
        $nowFree = (float) ($data['price'] ?? $plan->price) <= 0;
        $errors = [];
        if ($wasFree !== $nowFree) {
            $errors['price'] = $wasFree
                ? 'Este es un plan gratuito: su precio se queda en 0 (a él pasan las cuentas cuyo plan vence). Para vender un plan nuevo, créalo aparte.'
                : 'Un plan de pago no puede pasar a precio 0: se trataría como gratuito. Si ya no quieres ofrecerlo, desactívalo.';
        }
        if ($wasFree && array_key_exists('active', $data) && !$data['active']) {
            $errors['active'] = 'El plan gratuito no se puede desactivar: a él pasan las cuentas cuyo plan vence.';
        }
        if ($errors) {
            return ['ok' => false, 'errors' => $errors, 'changes' => []];
        }

        $plan->fill($data);
        $changes = [];
        foreach ($plan->getDirty() as $key => $new) {
            $changes[$key] = ['de' => $plan->getOriginal($key), 'a' => $new];
        }
        if ($changes) {
            $plan->save();
            Log::info('plans.admin_update', ['plan_id' => $plan->id, 'slug' => $plan->slug, 'admin_id' => $adminId, 'changes' => $changes]);
        }

        return ['ok' => true, 'errors' => [], 'changes' => $changes];
    }
}
