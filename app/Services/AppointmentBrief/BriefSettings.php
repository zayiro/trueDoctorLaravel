<?php

declare(strict_types=1);

namespace App\Services\AppointmentBrief;

use App\Models\Setting;
use App\Services\AiModels\AiModelResolver;
use App\Services\AiPrompts\EditablePrompt;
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
    public const KEY_MODEL_FALLBACK = 'ai_brief_model_fallback';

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

    /** ¿Hay clave del proveedor del modelo principal elegido? */
    public static function hasApiKey(): bool
    {
        return self::hasKeyForModel(self::model());
    }

    /** ¿Hay clave del proveedor que sirve este modelo? Es la misma que lee AiJsonClient (config/services.php). */
    public static function hasKeyForModel(string $model): bool
    {
        $key = match (AiModelResolver::providerFor($model)) {
            'openai' => config('services.openai.key'),
            'claude' => config('services.anthropic.key'),
            default  => null,
        };

        return (string) $key !== '';
    }

    /** Interruptor general: apagado por defecto y siempre apagado si no hay clave del proveedor del modelo elegido. */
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

    /** Textos editables del prompt (Admin → Orientación IA), ya resueltos: el propio o el original. Los consume BriefText::systemPrompt(). */
    public static function promptTexts(): array
    {
        return [
            'style' => EditablePrompt::text('ai_brief', 'ai_brief_prompt_style'),
            'extra' => EditablePrompt::text('ai_brief', 'ai_brief_prompt_extra'),
        ];
    }

    /** Modelo de respaldo válido (de la lista, distinto del principal) o null si no hay. */
    public static function fallbackModel(): ?string
    {
        return self::resolveFallback(self::get(self::KEY_MODEL_FALLBACK), self::model());
    }

    /** Regla única del respaldo: debe estar en la lista de la Orientación IA y no repetir al principal; si no, no hay respaldo. */
    public static function resolveFallback(?string $stored, string $primary): ?string
    {
        $stored = $stored === null ? '' : trim($stored);

        return ($stored !== '' && $stored !== $primary && array_key_exists($stored, AiModelResolver::forModule('ai_brief'))) ? $stored : null;
    }

    /** Modelos a probar, en orden: el principal y, si hay, el de respaldo. @return string[] */
    public static function models(): array
    {
        $fallback = self::fallbackModel();

        return $fallback === null ? [self::model()] : [self::model(), $fallback];
    }

    /** Nombre del proveedor de un modelo, para los avisos del admin. */
    public static function providerLabel(string $model): string
    {
        return match (AiModelResolver::providerFor($model)) {
            'openai' => 'OpenAI',
            'claude' => 'Anthropic',
            default  => 'la IA',
        };
    }

    /** Quién recibe el motivo hoy: «OpenAI», «Anthropic» o «OpenAI y Anthropic» (principal y respaldo). */
    public static function providersText(): string
    {
        return implode(' y ', array_values(array_unique(array_map([self::class, 'providerLabel'], self::models()))));
    }

    public static function model(): string
    {
        $value = self::get(self::KEY_MODEL);
        if ($value !== null && array_key_exists($value, AiModelResolver::forModule('ai_brief'))) {
            return $value;
        }

        $default = (string) config('services.openai.vision_model', 'gpt-4o');

        return array_key_exists($default, AiModelResolver::forModule('ai_brief')) ? $default : 'gpt-4o';
    }
}
