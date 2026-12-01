<?php

declare(strict_types=1);

namespace App\Services\Analytics;

/**
 * Tipo de dispositivo a partir del user agent (el texto con el que el navegador se identifica).
 * Clase pura: sin base de datos ni dependencias. Resultado: desktop | mobile | tablet | unknown.
 *
 * Límite conocido: un iPad con Safari en «modo escritorio» se identifica como Mac, así que cuenta como escritorio.
 */
final class UserAgentInfo
{
    public static function device(?string $userAgent): string
    {
        $ua = trim((string) $userAgent);

        if ($ua === '') {
            return 'unknown';
        }

        // Tableta primero: el iPad también dice «Mobile», y un Android sin «Mobile» es tableta.
        if (preg_match('/ipad|tablet|kindle|silk\/|playbook|nexus (7|9|10)/i', $ua)
            || (stripos($ua, 'android') !== false && stripos($ua, 'mobile') === false)) {
            return 'tablet';
        }

        if (preg_match('/mobi|iphone|ipod|android|windows phone|iemobile|blackberry|opera mini/i', $ua)) {
            return 'mobile';
        }

        return 'desktop';
    }
}
