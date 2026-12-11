<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeInterface;

/**
 * ÚNICA fuente de los días de la semana. Formato ISO: 1 = lunes … 7 = domingo (como en schedules.day).
 *
 * Los controladores, las vistas y los modelos piden aquí los nombres; nadie vuelve a escribir la lista.
 */
final class Weekdays
{
    private const NAMES = [
        1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo',
    ];

    private const INITIALS = [
        1 => 'L', 2 => 'Ma', 3 => 'Mi', 4 => 'J', 5 => 'V', 6 => 'S', 7 => 'D',
    ];

    /** @return array<int, string> */
    public static function names(): array
    {
        return self::NAMES;
    }

    /** @return array<int, string> */
    public static function initials(): array
    {
        return self::INITIALS;
    }

    public static function isValid(int $day): bool
    {
        return isset(self::NAMES[$day]);
    }

    /** Acepta el 0 de otras convenciones (domingo) y lo lleva a 7. */
    public static function normalize(int $day): int
    {
        return $day === 0 ? 7 : $day;
    }

    public static function name(int $day): string
    {
        return self::NAMES[self::normalize($day)] ?? 'Desconocido';
    }

    /** Día ISO de una fecha. */
    public static function ofDate(DateTimeInterface $date): int
    {
        return (int) $date->format('N');
    }

    /** Equivalente para DAYOFWEEK() de MySQL (1 = domingo … 7 = sábado). */
    public static function mysqlDayOfWeek(int $day): int
    {
        $day = self::normalize($day);

        return $day === 7 ? 1 : $day + 1;
    }
}
