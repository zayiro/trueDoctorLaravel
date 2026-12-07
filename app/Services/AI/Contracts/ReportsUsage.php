<?php

namespace App\Services\AI\Contracts;

/**
 * Un driver que sabe decir cuánto consumió en su última llamada (segundos de audio, tokens), para el registro de costos.
 * Es opcional: un driver que no lo implemente simplemente no aporta medidas.
 */
interface ReportsUsage
{
    /** @return array<string, mixed> medidas de la ÚLTIMA llamada; [] si aún no hubo ninguna. */
    public function lastUsage(): array;
}
