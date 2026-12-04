<?php

declare(strict_types=1);

namespace App\Services\DoctorAi;

use App\Models\Setting;

/**
 * chatmed: lectura tipada de los ajustes del asistente clínico IA para médicos.
 * Si una llave no existe en `settings`, se usa el valor de arranque de config/doctor_ai.php.
 */
final class DoctorAiSettings
{
    public static function value(string $key)
    {
        $default = config("doctor_ai.defaults.{$key}");

        try {
            $stored = Setting::get($key);
        } catch (\Throwable) {
            $stored = null;
        }

        return ($stored === null || $stored === '') ? $default : $stored;
    }

    public static function int(string $key): int
    {
        return (int) static::value($key);
    }

    /** Apagado por defecto: se enciende desde Admin → Chat IA médicos. */
    public static function enabled(): bool
    {
        return static::int('doctor_ai_enabled') === 1;
    }

    /** Preguntas permitidas por cita según el plan ('free' | 'paid'). */
    public static function maxMessages(string $tier): int
    {
        return max(1, static::int($tier === 'paid' ? 'doctor_ai_max_messages_paid' : 'doctor_ai_max_messages_free'));
    }
}
