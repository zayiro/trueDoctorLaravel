<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Única fuente de verdad de QUÉ proveedores de IA existen y cuáles usa el escriba (tablas ai_providers y
 * ai_scribe_settings). Las API keys no están aquí: siguen en config/.env. Sin memoria entre llamadas a propósito:
 * un worker de cola de larga vida debe ver los cambios sin reiniciarse. Si las tablas no existen, responde con lo de config/ai.php.
 */
final class AiRegistry
{
    private const FALLBACK = [
        'deepseek' => 'DeepSeek', 'anthropic' => 'Claude (Anthropic)', 'openai' => 'OpenAI',
        'twilio' => 'Twilio', 'deepgram' => 'Deepgram',
    ];

    /** Respaldo si la tabla no existe: servidor de cada API. */
    private const FALLBACK_HOSTS = [
        'api.anthropic.com' => 'anthropic', 'api.openai.com' => 'openai', 'api.deepseek.com' => 'deepseek',
        'api.twilio.com' => 'twilio', 'api.deepgram.com' => 'deepgram',
    ];

    /** @return array<string, object> clave => fila, en orden */
    public static function providers(): array
    {
        try {
            if (Schema::hasTable('ai_providers')) {
                $out = [];
                foreach (DB::table('ai_providers')->orderBy('sort')->orderBy('id')->get() as $r) {
                    $out[$r->key] = $r;
                }
                if ($out) {
                    return $out;
                }
            }
        } catch (\Throwable) {
        }

        $out = [];
        foreach (self::FALLBACK as $k => $l) {
            $out[$k] = (object) ['key' => $k, 'label' => $l, 'enabled' => 1, 'credit_check' => 1];
        }

        return $out;
    }

    public static function label(string $key): string
    {
        return self::providers()[$key]->label ?? $key;
    }

    /** Para qué se usa el proveedor (texto del panel de créditos). */
    public static function purpose(string $key): string
    {
        return (string) (self::providers()[$key]->purpose ?? '');
    }

    /**
     * Servidor de la API → clave del proveedor. Se consulta en CADA respuesta HTTP de la app, por eso se guarda 5 minutos en caché
     * (el resto del registro no se guarda a propósito).
     * @return array<string,string>
     */
    public static function hosts(): array
    {
        try {
            return \Illuminate\Support\Facades\Cache::remember('ai.registry.hosts', 300, function () {
                $out = [];
                foreach (self::providers() as $k => $p) {
                    $h = trim((string) ($p->api_host ?? ''));
                    if ($h !== '') {
                        $out[$h] = $k;
                    }
                }

                return $out ?: self::FALLBACK_HOSTS;
            });
        } catch (\Throwable) {
            return self::FALLBACK_HOSTS;
        }
    }

    public static function isEnabled(string $key): bool
    {
        $p = self::providers()[$key] ?? null;

        return $p !== null && (bool) $p->enabled;
    }

    /** Proveedores cuyo saldo se consulta y se avisa (el panel de créditos). @return string[] */
    public static function creditProviders(): array
    {
        return array_keys(array_filter(self::providers(), fn ($p) => (bool) $p->enabled && (bool) $p->credit_check));
    }

    public static function settings(): object
    {
        try {
            if (Schema::hasTable('ai_scribe_settings') && ($row = DB::table('ai_scribe_settings')->orderBy('id')->first())) {
                return $row;
            }
        } catch (\Throwable) {
        }

        $model = (string) config('ai.transcription.deepgram.model', 'nova-2-medical');

        return (object) [
            'transcription_provider' => (string) config('ai.transcription.driver', 'deepgram'),
            'structuring_provider' => (string) config('ai.scribe.driver', 'deepseek'),
            'structuring_model' => null,
            'transcription_models' => json_encode(['*' => $model]),
            'default_language' => (string) config('ai.transcription.deepgram.language', 'es'),
        ];
    }

    public static function transcriptionProvider(): string
    {
        return (string) (self::settings()->transcription_provider ?: 'deepgram');
    }

    public static function structuringProvider(): string
    {
        return (string) (self::settings()->structuring_provider ?: 'deepseek');
    }

    public static function structuringModel(): string
    {
        return (string) (self::settings()->structuring_model ?: config('ai.scribe.deepseek.model') ?: 'deepseek-chat');
    }

    public static function defaultLanguage(): string
    {
        return (string) (self::settings()->default_language ?: 'es');
    }

    /** ¿Usar «es-419» (español de Latinoamérica) para pacientes de LATAM? Apagado por defecto: se activa tras probarlo. */
    public static function regionalSpanish(): bool
    {
        return (bool) (self::settings()->regional_spanish ?? false);
    }

    /** Modelo de transcripción para un idioma: exacto (es-419), luego el principal (es), luego "*", luego config. */
    public static function transcriptionModel(?string $language = null): string
    {
        $raw = self::settings()->transcription_models ?? null;
        $map = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
        $lang = strtolower(trim((string) ($language ?: self::defaultLanguage())));
        $primary = explode('-', $lang)[0];

        return (string) ($map[$lang] ?? $map[$primary] ?? $map['*'] ?? config('ai.transcription.deepgram.model') ?? 'nova-2-medical');
    }
}
