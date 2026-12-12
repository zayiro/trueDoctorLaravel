<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Address;
use App\Models\Service;
use Closure;

/**
 * Regla única de modalidad: una consulta es VIRTUAL si su servicio o su sede son virtuales; si no, es presencial.
 *
 * La usan Appointment::isVirtual() (citas ya creadas) y los pasos que ocurren antes de crear la cita
 * (reserva del paciente, «Crear cita» del personal). Cualquier pantalla, correo o reporte pregunta aquí o a la cita.
 */
final class Modality
{
    public const VIRTUAL = 'virtual';
    public const PHYSICAL = 'physical';

    /**
     * @param Address|Closure|null $address La sede; puede darse como función para no cargarla si el servicio ya es virtual.
     */
    public static function isVirtual(?Service $service, Address|Closure|null $address): bool
    {
        if ($service?->type === self::VIRTUAL) {
            return true;
        }

        $address = $address instanceof Closure ? $address() : $address;

        return $address?->type === self::VIRTUAL;
    }
}
