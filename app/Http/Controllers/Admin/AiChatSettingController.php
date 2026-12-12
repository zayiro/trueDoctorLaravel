<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiChatSession;
use App\Models\Setting;
use App\Services\AiChat\AiChatPrompt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AiChatSettingController extends Controller
{
    /** Textos del prompt que se editan desde el panel (el resto del prompt es fijo en AiChatPrompt). */
    private const PROMPT_TEXTS = ['ai_chat_prompt_style', 'ai_chat_prompt_method', 'ai_chat_prompt_extra'];

    /** Panel "Chat de Salud con IA": precios base, límites, modelos y pausa de ventas (la comisión de Wompi se configura en Configuraciones). */
    public function index(): View
    {
        $stored = Setting::where('group', 'ai_chat')->pluck('value', 'key')->all();
        $values = array_merge(config('ai_chat.defaults'), $stored);

        // Los textos del prompt se muestran como los usa el chat: si no hay uno propio, el original.
        $custom = [];
        foreach ([...self::PROMPT_TEXTS, 'ai_chat_emergency_lines'] as $key) {
            $custom[$key] = trim((string) ($stored[$key] ?? '')) !== '';
            if (! $custom[$key]) {
                $values[$key] = (string) config("ai_chat.defaults.{$key}");
            }
        }

        return view('administrator.ai-chat.settings', [
            'values' => $values,
            'custom' => $custom,
            'models' => config('ai_chat.models'),
            'stats' => AiChatSession::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all(),
        ]);
    }

    /** Valida y guarda solo los ajustes del chat (no toca los demás ajustes del sistema). */
    public function update(Request $request): RedirectResponse
    {
        // Saltos de línea y espacios se normalizan ANTES de validar el largo (el navegador manda \r\n y cuenta doble).
        foreach ([...self::PROMPT_TEXTS, 'ai_chat_emergency_lines'] as $key) {
            if ($request->has($key)) {
                $request->merge([$key => AiChatPrompt::clean((string) $request->input($key))]);
            }
        }

        $data = $request->validate($this->rules($request), [], [
            'ai_chat_prompt_style' => 'Estilo y tono',
            'ai_chat_prompt_method' => 'Método de la conversación',
            'ai_chat_prompt_extra' => 'Instrucciones adicionales',
            'ai_chat_emergency_lines' => 'Líneas de emergencia',
            'ai_chat_prompt_max_chars' => 'Largo máximo de cada texto',
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data as $key => $value) {
                $store = (in_array($key, self::PROMPT_TEXTS, true) || $key === 'ai_chat_emergency_lines')
                    ? AiChatPrompt::valueToStore($key, (string) $value)
                    : (string) $value;

                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $store, 'group' => 'ai_chat']
                );
            }
        });

        return redirect()->route('administrator.ai-chat.index')
            ->with('success', '✅ Configuración del Chat de Salud con IA guardada. Los textos del chat se usan desde el siguiente mensaje; precios y límites aplican a las sesiones nuevas.');
    }

    private function rules(?Request $request = null): array
    {
        $model = ['required', Rule::in(array_keys(config('ai_chat.models')))];

        // Tope de largo de cada texto del prompt: el que se envía en este mismo formulario (500 a 6000).
        $cap = max(500, min(6000, (int) ($request?->input('ai_chat_prompt_max_chars') ?? config('ai_chat.defaults.ai_chat_prompt_max_chars'))));
        $text = ['nullable', 'string', 'max:' . $cap];

        return [
            'ai_chat_price_20' => ['required', 'integer', 'min:3000', 'max:500000'],
            'ai_chat_price_30' => ['required', 'integer', 'min:3000', 'max:500000'],
            'ai_chat_max_messages_20' => ['required', 'integer', 'min:5', 'max:200'],
            'ai_chat_max_messages_30' => ['required', 'integer', 'min:5', 'max:200'],
            'ai_chat_max_chars' => ['required', 'integer', 'min:100', 'max:4000'],
            'ai_chat_max_reply_words' => ['required', 'integer', 'min:50', 'max:1000'],
            'ai_chat_offtopic_limit' => ['required', 'integer', 'min:1', 'max:10'],
            'ai_chat_expiry_days' => ['required', 'integer', 'min:1', 'max:60'],
            'ai_chat_retention_days' => ['required', 'integer', 'min:7', 'max:365'],
            'ai_chat_nudge_seconds' => ['required', 'integer', 'min:30', 'max:600'],
            'ai_chat_id_max_attempts' => ['required', 'integer', 'min:3', 'max:10'],
            'ai_chat_sales_paused' => ['required', Rule::in(['0', '1'])],
            'ai_chat_model_chat' => $model,
            'ai_chat_model_report' => $model,
            'ai_chat_model_fallback' => $model,
            'ai_chat_prompt_max_chars' => ['required', 'integer', 'min:500', 'max:6000'],
            'ai_chat_prompt_style' => $text,
            'ai_chat_prompt_method' => $text,
            'ai_chat_prompt_extra' => $text,
            'ai_chat_emergency_lines' => ['nullable', 'string', 'max:300'],
        ];
    }
}
