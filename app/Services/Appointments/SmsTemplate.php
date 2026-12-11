<?php

declare(strict_types=1);

namespace App\Services\Appointments;

use Illuminate\Support\Str;

/**
 * agenda-sms: reglas puras (sin base de datos) de los textos y los tiempos de los SMS de las citas.
 * Las usan los ajustes (AppointmentSmsSettings), el servicio (AppointmentSmsReminders) y el panel del admin:
 * así cada regla vive en un solo lugar.
 */
final class SmsTemplate
{
    /** Variables que se pueden escribir en los textos: nombre => explicación que ve el administrador. */
    public const VARIABLES = [
        'nombre'     => 'Primer nombre del paciente',
        'fecha'      => 'Fecha de la cita (dd/mm/aaaa)',
        'hora'       => 'Hora de inicio (hh:mm AM/PM)',
        'referencia' => 'Referencia de la cita',
        'cuando'     => 'Cuánto falta para la cita (20 min, 2 h, 1 dia)',
    ];

    /** Valores de ejemplo para la vista previa del panel. */
    public const SAMPLE = [
        'nombre'     => 'Maria',
        'fecha'      => '15/12/2026',
        'hora'       => '03:20 PM',
        'referencia' => '261215-ABC',
        'cuando'     => '20 min',
    ];

    public const MIN_LEAD_MINUTES = 5;
    public const MAX_LEAD_MINUTES = 10080; // 7 días
    public const MAX_LEADS = 4;
    public const MAX_LENGTH = 320;
    public const SINGLE_SMS_LENGTH = 160;
    public const SEGMENT_LENGTH = 153;

    /** Texto final: variables reemplazadas, sin tildes ni emojis (cada SMS cuesta menos) y sin espacios de más. */
    public static function render(string $template, array $values): string
    {
        $text = (string) preg_replace_callback(
            '/\{([a-z]+)\}/',
            static fn (array $m): string => array_key_exists($m[1], $values) ? (string) $values[$m[1]] : $m[0],
            $template
        );

        return trim((string) preg_replace('/\s+/u', ' ', Str::ascii($text)));
    }

    /** Variables escritas entre llaves que no existen (para avisarle al administrador). */
    public static function unknownVariables(string $template): array
    {
        preg_match_all('/\{([^{}]*)\}/', $template, $m);

        return array_values(array_unique(array_filter(
            $m[1],
            static fn (string $name): bool => !array_key_exists($name, self::VARIABLES)
        )));
    }

    /**
     * «1440, 20» → [1440, 20]. Ignora lo inválido, sin repetidos, de mayor a menor (primero el aviso más lejano).
     *
     * @return int[]
     */
    public static function parseLeads(string $raw): array
    {
        $found = [];

        foreach (self::tokens($raw) as $token) {
            if (ctype_digit($token)) {
                $n = (int) $token;
                if ($n >= self::MIN_LEAD_MINUTES && $n <= self::MAX_LEAD_MINUTES) {
                    $found[$n] = $n;
                }
            }
        }

        rsort($found);

        return array_slice(array_values($found), 0, self::MAX_LEADS);
    }

    /** Mensaje de error para el administrador, o null si la lista de tiempos es válida. */
    public static function leadsError(string $raw): ?string
    {
        $tokens = self::tokens($raw);

        if ($tokens === []) {
            return 'Escribe al menos un tiempo en minutos, por ejemplo 20.';
        }

        $unique = [];
        foreach ($tokens as $token) {
            if (!ctype_digit($token) || (int) $token < self::MIN_LEAD_MINUTES || (int) $token > self::MAX_LEAD_MINUTES) {
                return '«' . mb_substr($token, 0, 12) . '» no es válido: usa minutos enteros entre '
                    . self::MIN_LEAD_MINUTES . ' y ' . self::MAX_LEAD_MINUTES . ' (7 días).';
            }
            $unique[(int) $token] = true;
        }

        return count($unique) > self::MAX_LEADS ? 'Máximo ' . self::MAX_LEADS . ' tiempos de aviso por cita.' : null;
    }

    /** 20 → «20 min», 90 → «1 h 30 min», 120 → «2 h», 1440 → «1 dia», 2880 → «2 dias». */
    public static function humanLead(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes . ' min';
        }

        if ($minutes >= 1440 && $minutes % 1440 === 0) {
            $days = intdiv($minutes, 1440);

            return $days . ($days === 1 ? ' dia' : ' dias');
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $rest === 0 ? $hours . ' h' : $hours . ' h ' . $rest . ' min';
    }

    /** Cuántos SMS cuesta un texto (160 caracteres el primero; luego 153 por parte). */
    public static function segments(string $text): int
    {
        $length = mb_strlen($text);

        return $length <= self::SINGLE_SMS_LENGTH ? 1 : (int) ceil($length / self::SEGMENT_LENGTH);
    }

    /** @return string[] */
    private static function tokens(string $raw): array
    {
        return preg_split('/[\s,;]+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
