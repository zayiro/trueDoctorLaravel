<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AiModels\AiModelResolver;
use App\Services\AiPrompts\EditablePrompt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** chatmed-b: panel "Chat IA médicos" (encender/apagar, límites, modelos y contadores). Nunca muestra contenido de chats. */
class DoctorAiSettingController extends Controller
{
    public function index(): View
    {
        $stored = Setting::where('group', 'doctor_ai')->pluck('value', 'key')->all();

        [$values, $custom] = EditablePrompt::forAdmin('doctor_ai', $stored, array_merge(config('doctor_ai.defaults'), $stored));

        return view('administrator.doctor-ai.settings', [
            'values' => $values,
            'custom' => $custom,
            'models' => AiModelResolver::forModule('doctor_ai'),
            'stats' => $this->stats(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        EditablePrompt::normalizeRequest('doctor_ai', $request);

        $data = $request->validate($this->rules($request), [], EditablePrompt::attributes('doctor_ai'));

        DB::transaction(function () use ($data) {
            foreach ($data as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => EditablePrompt::storeValue('doctor_ai', $key, (string) $value), 'group' => 'doctor_ai']);
            }
        });

        return redirect()->route('administrator.doctor-ai.index')
            ->with('success', '✅ Configuración del Chat IA para médicos guardada. Aplica de inmediato a las citas en curso.');
    }

    /** Solo contadores (últimos 30 días y hoy). Sin contenido de preguntas ni respuestas. */
    private function stats(): array
    {
        try {
            $since = now()->subDays(30);
            $row = DB::table('doctor_ai_chats')->where('created_at', '>=', $since)
                ->selectRaw('count(*) as chats, coalesce(sum(user_message_count),0) as questions, coalesce(sum(offtopic_count),0) as offtopic, coalesce(sum(tokens_in),0) as tin, coalesce(sum(tokens_out),0) as tout')
                ->first();
            $today = (int) DB::table('doctor_ai_chats')->where('created_at', '>=', now()->startOfDay())->sum('user_message_count');
            $tiers = DB::table('doctor_ai_chats')->where('created_at', '>=', $since)->selectRaw('tier, count(*) as n')->groupBy('tier')->pluck('n', 'tier')->all();

            return [
                'chats' => (int) $row->chats, 'questions' => (int) $row->questions, 'offtopic' => (int) $row->offtopic,
                'tokens_in' => (int) $row->tin, 'tokens_out' => (int) $row->tout, 'today' => $today,
                'free' => (int) ($tiers['free'] ?? 0), 'paid' => (int) ($tiers['paid'] ?? 0),
            ];
        } catch (\Throwable) {
            return ['chats' => 0, 'questions' => 0, 'offtopic' => 0, 'tokens_in' => 0, 'tokens_out' => 0, 'today' => 0, 'free' => 0, 'paid' => 0];
        }
    }

    private function rules(?Request $request = null): array
    {
        $model = ['required', Rule::in(array_keys(AiModelResolver::forModule('doctor_ai')))];

        return [
            'doctor_ai_enabled' => ['required', Rule::in(['0', '1'])],
            'doctor_ai_max_messages_free' => ['required', 'integer', 'min:1', 'max:100'],
            'doctor_ai_max_messages_paid' => ['required', 'integer', 'min:1', 'max:300'],
            'doctor_ai_max_chars' => ['required', 'integer', 'min:100', 'max:2000'],
            'doctor_ai_max_reply_words' => ['required', 'integer', 'min:50', 'max:600'],
            'doctor_ai_offtopic_limit' => ['required', 'integer', 'min:1', 'max:10'],
            'doctor_ai_daily_cap' => ['required', 'integer', 'min:0', 'max:5000'],
            'doctor_ai_purge_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'doctor_ai_send_specialty' => ['required', Rule::in(['0', '1'])],
            'doctor_ai_model' => $model,
            'doctor_ai_model_fallback' => $model,
            ...EditablePrompt::rules('doctor_ai', $request),
        ];
    }
}
