<?php

// preguntas-ficha: el plan con el que se rige un médico (única fuente para lo que se muestra en su ficha según el plan).
namespace App\Support;

use App\Models\Doctor;
use App\Models\Plan;

final class DoctorPlan
{
    /**
     * Plan del médico (el de sus ajustes). Si no tiene uno, el plan de médico activo más barato, para que el tope
     * siempre salga de la tabla plans y nunca del código.
     */
    public static function for(Doctor $doctor): ?Plan
    {
        try {
            $plan = $doctor->settings?->plan;
        } catch (\Throwable) {
            $plan = null;
        }

        return $plan ?: Plan::query()->where('applicable_role', 'doctor')->where('active', true)->orderBy('price')->first();
    }
}
