<?php

namespace App\Services\AiPrompts;

use App\Models\Setting;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Motor ÚNICO de los textos de IA editables desde el admin (Chat de Salud IA y los módulos que se vayan sumando).
 *
 * No sabe nada de ningún módulo en particular: todo sale de config/ai_prompts.php. Aquí está la lógica que antes
 * vivía dentro de AiChatPrompt: limpiar el texto, elegir el propio o el original, guardar vacío cuando es igual
 * al original, validar el largo y preparar lo que muestra la pantalla.
 */
final class EditablePrompt
{
    /** Tope duro de cada texto al armar el prompt (el tope que se ve en el admin es menor o igual). */
    public const HARD_CAP = 6000;

    /** @return array<string,mixed> */
    public static function definition(string $module): array
    {
        $def = config("ai_prompts.modules.{$module}");
        if (! is_array($def)) {
            throw new InvalidArgumentException("Módulo de prompt desconocido: {$module}");
        }

        return $def;
    }

    /** Todas las claves del módulo que se limpian y guardan con la regla «igual al original = vacío». */
    public static function keys(string $module): array
    {
        $def = self::definition($module);

        return [...array_keys($def['texts']), ...($def['also_stored'] ?? [])];
    }

    /** Texto original de una clave, ya limpio. */
    public static function original(string $module, string $key): string
    {
        return self::clean((string) config(self::definition($module)['defaults'] . ".{$key}"));
    }

    /** Texto que usa la IA: el del admin; si queda vacío (o solo espacios), el original. Siempre con el tope duro. */
    public static function text(string $module, string $key): string
    {
        $stored = Setting::get($key);
        $text = self::clean((string) $stored);
        if ($text === '') {
            $text = self::original($module, $key);
        }

        return mb_substr($text, 0, self::HARD_CAP);
    }

    /** Normaliza un texto: saltos de línea \n, sin caracteres de control, sin más de una línea en blanco seguida. */
    public static function clean(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[^\P{C}\n\t]+/u', '', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /** Lo que se guarda en settings: vacío si el texto es igual al original (así los cambios futuros del original sí llegan). */
    public static function valueToStore(string $module, string $key, ?string $value): string
    {
        $clean = self::clean((string) $value);

        return $clean === self::original($module, $key) ? '' : $clean;
    }

    /** Valor a guardar para cualquier clave validada del formulario: las del motor pasan por valueToStore; las demás, tal cual. */
    public static function storeValue(string $module, string $key, string $value): string
    {
        return in_array($key, self::keys($module), true) ? self::valueToStore($module, $key, $value) : $value;
    }

    /** Saltos de línea y espacios se normalizan ANTES de validar el largo (el navegador manda \r\n y cuenta doble). */
    public static function normalizeRequest(string $module, Request $request): void
    {
        foreach (self::keys($module) as $key) {
            if ($request->has($key)) {
                $request->merge([$key => self::clean((string) $request->input($key))]);
            }
        }
    }

    /**
     * Reglas de validación del tope y de cada texto editable (el largo de cada texto lo limita el tope que se envía en el mismo formulario).
     *
     * @return array<string,array<int,string>>
     */
    public static function rules(string $module, ?Request $request = null): array
    {
        $def = self::definition($module);
        $capKey = $def['cap_key'];
        $cap = max(500, min(6000, (int) ($request?->input($capKey) ?? config($def['defaults'] . ".{$capKey}"))));

        $rules = [$capKey => ['required', 'integer', 'min:500', 'max:6000']];
        foreach (array_keys($def['texts']) as $key) {
            $rules[$key] = ['nullable', 'string', 'max:' . $cap];
        }

        return $rules;
    }

    /** Nombres de los campos para los mensajes de validación. */
    public static function attributes(string $module): array
    {
        $def = self::definition($module);
        $out = [$def['cap_key'] => $def['cap_label']];
        foreach ($def['texts'] as $key => $meta) {
            $out[$key] = preg_replace('/\s*\(opcional\)\s*$/u', '', $meta['label']);
        }

        return $out;
    }

    /**
     * Lo que muestra la pantalla: cada texto como lo usa la IA (si no hay uno propio, el original) y si es «personalizado».
     *
     * @param  array<string,mixed>  $stored  lo guardado en settings para el módulo (clave => valor)
     * @param  array<string,mixed>  $values  valores de la pantalla (guardados sobre los de arranque)
     * @return array{0: array<string,mixed>, 1: array<string,bool>}  [valores, personalizado]
     */
    public static function forAdmin(string $module, array $stored, array $values): array
    {
        $defaults = self::definition($module)['defaults'];
        $custom = [];
        foreach (self::keys($module) as $key) {
            $custom[$key] = trim((string) ($stored[$key] ?? '')) !== '';
            if (! $custom[$key]) {
                $values[$key] = (string) config("{$defaults}.{$key}");
            }
        }

        return [$values, $custom];
    }
}
