<?php

declare(strict_types=1);

namespace App\Services\DoctorAi;

/**
 * chatmed: ventana de la cita (de start_time a end_time, en la zona horaria de la cita).
 * Lógica PURA (sin base de datos ni facades): solo fecha y hora.
 */
final class DoctorAiWindow
{
    public const FALLBACK_TZ = 'America/Bogota';

    /**
     * @return array{start: \DateTimeImmutable, end: \DateTimeImmutable, tz: string}|null null si faltan datos válidos
     */
    public static function compute(?string $date, ?string $startTime, ?string $endTime, ?int $duration, ?string $tz): ?array
    {
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', trim((string) $date), $m) !== 1) {
            return null;
        }
        $day = $m[1];
        $zone = self::zone($tz);

        $start = self::at($day, $startTime, $zone);
        if ($start === null) {
            return null;
        }

        $end = self::at($day, $endTime, $zone);
        if ($end === null || $end <= $start) {
            $minutes = (int) $duration;
            if ($minutes <= 0) {
                return null;
            }
            $end = $start->modify('+' . $minutes . ' minutes');
        }

        return ['start' => $start, 'end' => $end, 'tz' => $zone->getName()];
    }

    /** 'before' (aún no empieza) | 'open' (en curso) | 'after' (ya terminó). */
    public static function state(array $window, \DateTimeInterface $now): string
    {
        $t = $now->getTimestamp();

        if ($t < $window['start']->getTimestamp()) {
            return 'before';
        }

        return $t >= $window['end']->getTimestamp() ? 'after' : 'open';
    }

    private static function zone(?string $tz): \DateTimeZone
    {
        $tz = trim((string) $tz);

        try {
            return new \DateTimeZone($tz !== '' ? $tz : self::FALLBACK_TZ);
        } catch (\Throwable) {
            return new \DateTimeZone(self::FALLBACK_TZ);
        }
    }

    private static function at(string $day, ?string $time, \DateTimeZone $zone): ?\DateTimeImmutable
    {
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?/', trim((string) $time), $m) !== 1) {
            return null;
        }
        [$h, $i, $s] = [(int) $m[1], (int) $m[2], (int) ($m[3] ?? 0)];
        if ($h > 23 || $i > 59 || $s > 59) {
            return null;
        }

        try {
            return (new \DateTimeImmutable($day . ' 00:00:00', $zone))->setTime($h, $i, $s);
        } catch (\Throwable) {
            return null;
        }
    }
}
