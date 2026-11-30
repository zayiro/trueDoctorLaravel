<?php

declare(strict_types=1);

namespace App\Services\AppointmentBrief;

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Ajustes de la orientación IA (tabla `settings`, grupo ai_brief). Se administran en /admin/ai-brief.
 */
final class BriefSettings
{
    public const KEY_ENABLED    = 'ai_brief_enabled';
    public const KEY_ENABLED_AT = 'ai_brief_enabled_at';
    public const KEY_EMAIL_AREA = 'ai_brief_email_area';
    public const KEY_MODEL      = 'ai_brief_model';

    /** Modelos que el panel permite elegir. */
    public const MODEL_OPTIONS = [
        'gpt-4o'      => 'GPT-4o',
        'gpt-4o-mini' => 'GPT-4o mini (más económico)',
    ];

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
        $attrs = ['value' => $value];
        try {
            if (Schema::hasColumn('settings', 'group')) {
                $attrs['group'] = 'ai_brief';
            }
        } catch (Throwable) {
            // sin grupo
        }

        Setting::updateOrCreate(['key' => $key], $attrs);
    }

    public static function hasApiKey(): bool
    {
        return (string) (config('openai.api_key') ?: config('services.openai.key')) !== '';
    }

    /** Interruptor general: apagado por defecto y siempre apagado si no hay clave de OpenAI. */
    public static function enabled(): bool
    {
        return self::get(self::KEY_ENABLED, '0') === '1' && self::hasApiKey();
    }

    /** Desde cuándo está encendida: solo las citas creadas después vieron el aviso al paciente. */
    public static function enabledAt(): ?Carbon
    {
        $value = self::get(self::KEY_ENABLED_AT);
        if ($value === null) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    public static function emailArea(): bool
    {
        return self::get(self::KEY_EMAIL_AREA, '1') === '1';
    }

    public static function model(): string
    {
        $value = self::get(self::KEY_MODEL);
        if ($value !== null && array_key_exists($value, self::MODEL_OPTIONS)) {
            return $value;
        }

        $default = (string) config('services.openai.vision_model', 'gpt-4o');

        return array_key_exists($default, self::MODEL_OPTIONS) ? $default : 'gpt-4o';
    }
}
