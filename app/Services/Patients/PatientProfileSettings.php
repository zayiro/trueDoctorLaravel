<?php

declare(strict_types=1);

namespace App\Services\Patients;

use App\Models\Setting;
use Throwable;

/**
 * Ajustes del perfil clínico del paciente (tabla `settings`, grupo patient_profile).
 * Se administran en /admin/patient-profile. Los valores por defecto viven AQUÍ, en un solo lugar.
 */
final class PatientProfileSettings
{
    public const GROUP = 'patient_profile';

    public const KEY_THRESHOLD     = 'patient_profile_threshold';
    public const KEY_AI_ANNOUNCED  = 'patient_profile_ai_report_announced';
    public const WEIGHT_PREFIX     = 'patient_profile_weight_';

    // ---- Recordatorios (fase 2)
    public const KEY_REMINDERS_ENABLED   = 'patient_profile_reminders_enabled';
    public const KEY_REMINDERS_PER_MONTH = 'patient_profile_reminders_per_month';
    public const KEY_REMINDERS_MIN_DAYS  = 'patient_profile_reminders_min_days';
    public const KEY_REMINDERS_FIRST_AFTER_DAYS = 'patient_profile_reminders_first_after_days';
    public const KEY_REMINDERS_MAX_TOTAL = 'patient_profile_reminders_max_total';
    public const KEY_REMINDERS_STOP_PERCENT = 'patient_profile_reminders_stop_percent';
    public const KEY_REMINDERS_PER_RUN   = 'patient_profile_reminders_per_run';
    public const KEY_PRE_ENABLED         = 'patient_profile_pre_appointment_enabled';
    public const KEY_PRE_HOURS           = 'patient_profile_pre_appointment_hours';

    public const DEFAULT_THRESHOLD = 60;

    public static function get(string $key, ?string $default = null): ?string
    {
        try {
            $value = Setting::get($key, $default);
        } catch (Throwable) {
            return $default;
        }

        return ($value === null || $value === '') ? $default : (string) $value;
    }

    public static function set(string $key, string $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => self::GROUP]);
    }

    /** Puntaje mínimo (0-100) para considerar el perfil suficiente. */
    public static function threshold(): int
    {
        $v = (int) self::get(self::KEY_THRESHOLD, (string) self::DEFAULT_THRESHOLD);

        return max(1, min(100, $v));
    }

    /** Peso (puntos) de una sección. Si no hay ajuste, el de fábrica de PatientProfileScore::SECTIONS. */
    public static function weight(string $section): int
    {
        $default = (int) (PatientProfileScore::SECTIONS[$section]['weight'] ?? 0);
        $v = self::get(self::WEIGHT_PREFIX . $section);

        return $v === null ? $default : max(0, min(100, (int) $v));
    }

    /**
     * ¿Los mensajes (correo, tarjeta) anuncian el informe con IA? Apagado hasta que el informe exista:
     * así no prometemos algo que todavía no se puede usar.
     */
    public static function aiReportAnnounced(): bool
    {
        return self::get(self::KEY_AI_ANNOUNCED, '0') === '1';
    }

    // ------------------------------------------------------------------ Recordatorios

    /** Interruptor general: apagado de fábrica; se enciende desde el admin después de probar con --dry-run. */
    public static function remindersEnabled(): bool
    {
        return self::get(self::KEY_REMINDERS_ENABLED, '0') === '1';
    }

    /** Máximo de recordatorios periódicos por mes calendario (hora de Bogotá). */
    public static function remindersPerMonth(): int
    {
        return max(1, min(8, (int) self::get(self::KEY_REMINDERS_PER_MONTH, '2')));
    }

    /** Días mínimos entre un recordatorio y el siguiente. */
    public static function remindersMinDays(): int
    {
        return max(1, min(60, (int) self::get(self::KEY_REMINDERS_MIN_DAYS, '10')));
    }

    /** Días que deben pasar desde el registro antes del primer recordatorio (el de bienvenida ya salió). */
    public static function remindersFirstAfterDays(): int
    {
        return max(0, min(60, (int) self::get(self::KEY_REMINDERS_FIRST_AFTER_DAYS, '3')));
    }

    /** Tope de recordatorios periódicos de por vida por paciente (0 = sin tope): no insistir para siempre. */
    public static function remindersMaxTotal(): int
    {
        return max(0, min(100, (int) self::get(self::KEY_REMINDERS_MAX_TOTAL, '6')));
    }

    /** Se deja de recordar cuando el puntaje llega a este porcentaje (100 = perfil completo). */
    public static function remindersStopPercent(): int
    {
        return max(50, min(100, (int) self::get(self::KEY_REMINDERS_STOP_PERCENT, '100')));
    }

    /** Tope de correos por ejecución diaria: cuida el límite del proveedor de correo. */
    public static function remindersPerRun(): int
    {
        return max(1, min(1000, (int) self::get(self::KEY_REMINDERS_PER_RUN, '100')));
    }

    public static function preAppointmentEnabled(): bool
    {
        return self::get(self::KEY_PRE_ENABLED, '1') === '1';
    }

    /** Horas antes de la cita en que se envía el recordatorio especial. */
    public static function preAppointmentHours(): int
    {
        return max(1, min(168, (int) self::get(self::KEY_PRE_HOURS, '48')));
    }
}
