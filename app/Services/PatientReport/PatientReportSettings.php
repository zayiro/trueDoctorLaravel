<?php

declare(strict_types=1);

namespace App\Services\PatientReport;

use App\Models\Setting;
use App\Services\AiModels\AiModelResolver;
use App\Services\AiPrompts\EditablePrompt;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Ajustes del informe clínico con IA del paciente (tabla `settings`, grupo patient_report).
 * Los valores por defecto viven AQUÍ, en un solo lugar. El modelo de IA NO está aquí: lo resuelve AiModelResolver.
 */
final class PatientReportSettings
{
    public const GROUP = 'patient_report';

    public const KEY_ENABLED       = 'patient_report_enabled';
    public const KEY_MIN_DAYS      = 'patient_report_min_days';
    public const KEY_PER_RUN       = 'patient_report_per_run';
    public const KEY_KEEP_VERSIONS = 'patient_report_keep_versions';
    public const KEY_MAX_HISTORIES = 'patient_report_max_histories';
    public const KEY_REFRESH_HOURS = 'patient_report_refresh_hours';
    public const KEY_FILES_MAX     = 'patient_report_files_max';
    public const KEY_FILES_IMAGES  = 'patient_report_files_max_images';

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

    /** Textos editables del prompt (Admin → Perfil clínico del paciente → Instrucciones del informe), ya resueltos: el propio o el original. Los consume PatientReportText::systemPrompt(). */
    public static function promptTexts(): array
    {
        return [
            'style' => EditablePrompt::text('patient_report', 'patient_report_prompt_style'),
            'extra' => EditablePrompt::text('patient_report', 'patient_report_prompt_extra'),
        ];
    }

    /** Interruptor general: apagado, no se genera ningún informe nuevo (los existentes se conservan). */
    public static function enabled(): bool
    {
        return in_array(strtolower((string) self::get(self::KEY_ENABLED, '1')), ['1', 'true', 'on', 'yes', 'si', 'sí'], true);
    }

    /** Días mínimos entre un informe y el siguiente aunque los datos cambien. */
    public static function minDays(): int
    {
        return max(0, min(365, (int) self::get(self::KEY_MIN_DAYS, '7')));
    }

    /** Tope de informes que el comando diario pone en cola por corrida (control de costo). */
    public static function perRun(): int
    {
        return max(1, min(5000, (int) self::get(self::KEY_PER_RUN, '50')));
    }

    /** Cuántas versiones terminadas se conservan por paciente. */
    public static function keepVersions(): int
    {
        return max(1, min(20, (int) self::get(self::KEY_KEEP_VERSIONS, '3')));
    }

    /** Cuántas historias firmadas (las más recientes) alimentan el informe. */
    public static function maxHistories(): int
    {
        return max(1, min(50, (int) self::get(self::KEY_MAX_HISTORIES, '10')));
    }

    /** Horas mínimas entre dos «actualizar ahora» pedidos por el paciente (control de costo). */
    public static function refreshHours(): int
    {
        return max(0, min(720, (int) self::get(self::KEY_REFRESH_HOURS, '24')));
    }

    /** Cuántos archivos adjuntos puede incluir el paciente en su informe (control de costo). */
    public static function filesMax(): int
    {
        return max(1, min(20, (int) self::get(self::KEY_FILES_MAX, '5')));
    }

    /** Cuántas páginas/imágenes se leen como máximo de cada archivo adjunto. */
    public static function filesMaxImages(): int
    {
        return max(1, min(40, (int) self::get(self::KEY_FILES_IMAGES, '12')));
    }

    /** Roles del modelo del informe => clave en el panel (la lee AiModelResolver: report_ai_{rol}_model). */
    public const MODEL_KEYS = ['primary' => 'report_ai_primary_model', 'fallback' => 'report_ai_fallback_model'];

    /** Lo que el admin tiene guardado para ese rol ('' = sin elegir: usa el mismo del informe de laboratorio). */
    public static function modelSetting(string $role): string
    {
        return (string) (self::get(self::MODEL_KEYS[$role] ?? '', '') ?? '');
    }

    /** Reglas de validación de la pantalla del admin. Solo modelos que leen imágenes (AiModelResolver::examOptions()). */
    public static function adminRules(): array
    {
        $models = array_keys(AiModelResolver::examOptions());

        return [
            'report_enabled'        => ['nullable', 'boolean'],
            'report_min_days'       => ['required', 'integer', 'min:0', 'max:365'],
            'report_per_run'        => ['required', 'integer', 'min:1', 'max:5000'],
            'report_keep'           => ['required', 'integer', 'min:1', 'max:20'],
            'report_max_histories'  => ['required', 'integer', 'min:1', 'max:50'],
            'report_refresh_hours'  => ['required', 'integer', 'min:0', 'max:720'],
            'report_files_max'      => ['nullable', 'integer', 'min:1', 'max:20'],
            'report_files_images'   => ['nullable', 'integer', 'min:1', 'max:40'],
            'report_model_primary'  => ['nullable', Rule::in($models)],
            'report_model_fallback' => ['nullable', Rule::in($models)],
        ];
    }

    /** Guarda lo validado por adminRules(). Los modelos van al grupo «ai», como los de laboratorio e imágenes. */
    public static function saveAdmin(array $d): void
    {
        self::set(self::KEY_ENABLED, ! empty($d['report_enabled']) ? '1' : '0');
        self::set(self::KEY_MIN_DAYS, (string) (int) $d['report_min_days']);
        self::set(self::KEY_PER_RUN, (string) (int) $d['report_per_run']);
        self::set(self::KEY_KEEP_VERSIONS, (string) (int) $d['report_keep']);
        self::set(self::KEY_MAX_HISTORIES, (string) (int) $d['report_max_histories']);
        self::set(self::KEY_REFRESH_HOURS, (string) (int) $d['report_refresh_hours']);
        if (isset($d['report_files_max'])) {
            self::set(self::KEY_FILES_MAX, (string) (int) $d['report_files_max']);
        }
        if (isset($d['report_files_images'])) {
            self::set(self::KEY_FILES_IMAGES, (string) (int) $d['report_files_images']);
        }

        foreach (['primary' => 'report_model_primary', 'fallback' => 'report_model_fallback'] as $role => $field) {
            Setting::updateOrCreate(['key' => self::MODEL_KEYS[$role]], ['value' => (string) ($d[$field] ?? ''), 'group' => 'ai']);
        }
    }
}
