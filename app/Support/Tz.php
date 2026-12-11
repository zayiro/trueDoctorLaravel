<?php

declare(strict_types=1);

namespace App\Support;

/**
 * latam-fase3a: fuente única de zona horaria.
 *
 *  - Tz::business()  → zona del negocio: la que usa el motor de disponibilidad (BookingSettings: Administración → Ajustes de agenda).
 *  - Tz::of($cita)   → zona de UNA cita: la que se guardó en appointments.timezone al reservar.
 *                      Si falta o no es válida, cae a la del negocio. Nunca lanza.
 *
 * Las citas guardan fecha y hora como «reloj de pared» (date + start_time); la zona de la cita es la que
 * convierte ese reloj en un instante real. Colombia y Panamá son UTC-5 sin horario de verano.
 */
final class Tz
{
    public const FALLBACK = 'America/Bogota';

    /** @var array<string,true>|null */
    private static ?array $known = null;

    /** Zona del negocio (reglas de disponibilidad). */
    public static function business(): string
    {
        $tz = self::clean(\App\Services\Appointments\BookingSettings::timezone());

        return $tz ?? self::FALLBACK;
    }

    /** Zona de una cita (modelo, fila o arreglo). Sin dato válido: la del negocio. */
    public static function of(mixed $appointment): string
    {
        try {
            $raw = is_array($appointment)
                ? ($appointment['timezone'] ?? null)
                : (is_object($appointment) ? ($appointment->timezone ?? null) : null);
        } catch (\Throwable) {
            $raw = null;
        }

        return self::clean($raw) ?? self::business();
    }

    public static function valid(mixed $tz): bool
    {
        return self::clean($tz) !== null;
    }

    private static function clean(mixed $tz): ?string
    {
        if (! is_string($tz)) {
            return null;
        }

        $tz = trim($tz);

        if ($tz === '') {
            return null;
        }

        self::$known ??= array_fill_keys(\DateTimeZone::listIdentifiers(), true);

        return isset(self::$known[$tz]) ? $tz : null;
    }
}
