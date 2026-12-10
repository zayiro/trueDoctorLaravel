<?php

declare(strict_types=1);

namespace App\Services\Plans;

use App\Models\Plan;

/**
 * ÚNICA fuente de «el plan de pago que el visitante eligió antes de tener cuenta».
 * Vive en la sesión (no en la base de datos): solo existe si la persona llegó desde la página de planes,
 * y caduca con la propia sesión. Lo escribe SubscriptionController y lo lee el aviso del registro y /plans/continue.
 */
final class PlanIntent
{
    private const KEY = 'plan_intent';

    public function remember(Plan $plan): void
    {
        session([self::KEY => ['plan_id' => (int) $plan->id, 'at' => now()->timestamp]]);
    }

    /** El plan pendiente, o null si no hay, caducó, ya no está activo o no es de pago. No lo borra. */
    public function peek(): ?Plan
    {
        $data = session(self::KEY);

        if (!is_array($data)) {
            return null;
        }

        $ttl = max(1, (int) config('session.lifetime', 120)) * 60;

        if (now()->timestamp - (int) ($data['at'] ?? 0) > $ttl) {
            $this->forget();

            return null;
        }

        $plan = Plan::find((int) ($data['plan_id'] ?? 0));

        if (!$plan || !$plan->active || (float) $plan->price <= 0) {
            $this->forget();

            return null;
        }

        return $plan;
    }

    public function forget(): void
    {
        session()->forget(self::KEY);
    }
}
