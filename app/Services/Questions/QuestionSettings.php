<?php

namespace App\Services\Questions;

use App\Models\Setting;
use App\Services\AiModels\AiModelResolver;
use App\Services\AiPrompts\EditablePrompt;

/** Lectura tipada de los ajustes de «Preguntas y respuestas». Si falta una llave en `settings`, vale la de config/questions.php. */
class QuestionSettings
{
    public static function value(string $key)
    {
        $stored = Setting::get($key);

        return ($stored === null || $stored === '') ? config("questions.defaults.{$key}") : $stored;
    }

    public static function int(string $key): int
    {
        return (int) static::value($key);
    }

    public static function enabled(): bool
    {
        return static::int('questions_enabled') === 1;
    }

    /** Modo automático: la IA aprueba/rechaza lo claro. Apagado (0) = la IA solo sugiere y todo pasa por la cola del administrador. */
    public static function autoMode(): bool
    {
        return static::int('questions_auto_mode') === 1;
    }

    public static function reviewSensitive(): bool
    {
        return static::int('questions_review_sensitive') === 1;
    }

    /** Texto editable del prompt del filtro (Admin → Preguntas y respuestas → Instrucciones del filtro), ya resuelto: el propio o el original (vacío). Lo consume QuestionTriageRules::systemPrompt(). */
    public static function promptTexts(): array
    {
        return ['extra' => EditablePrompt::text('questions', 'questions_prompt_extra')];
    }

    /** Modelo de IA del filtro (solo los marcados para «questions» en config/ai_models.php, vía AiModelResolver::forModule). */
    public static function aiModel(): string
    {
        $m = (string) static::value('questions_ai_model');

        return array_key_exists($m, AiModelResolver::forModule('questions')) ? $m : (string) config('questions.defaults.questions_ai_model');
    }

    /** Modelo de respaldo, o null si el administrador eligió «sin respaldo». */
    public static function aiFallbackModel(): ?string
    {
        $m = (string) static::value('questions_ai_model_fallback');

        return array_key_exists($m, AiModelResolver::forModule('questions')) ? $m : null;
    }

    /** Líneas de emergencia: las mismas que el Chat de Salud IA (una sola fuente), con su valor de arranque. */
    public static function emergencyLines(): string
    {
        $stored = trim((string) Setting::get('ai_chat_emergency_lines'));

        return $stored !== '' ? $stored : (string) config('ai_chat.defaults.ai_chat_emergency_lines', 'en Colombia, el 123');
    }

    /** Días (desde que confirmó) de los correos de seguimiento autorizados. Ej.: «7, 15, 30» → [7, 15, 30]. */
    public static function followupDays(): array
    {
        $days = array_map('intval', preg_split('/[\s,;]+/', (string) static::value('questions_followup_days'), -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $days = array_values(array_unique(array_filter($days, fn ($d) => $d >= 1 && $d <= 365)));
        sort($days);

        return $days;
    }
}
