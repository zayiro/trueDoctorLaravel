<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Setting;
use App\Services\AiModels\AiModelResolver;
use App\Services\AiPrompts\EditablePrompt;
use App\Services\Questions\QuestionIntake;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuestionSettingController extends Controller
{
    /** Panel «Preguntas y respuestas»: interruptor de la sección, límites anti-spam y plazos. */
    public function index(): View
    {
        $stored = Setting::where('group', 'questions')->pluck('value', 'key')->all();

        [$values, $custom] = EditablePrompt::forAdmin('questions', $stored, array_merge(config('questions.defaults'), $stored));

        return view('administrator.questions.settings', [
            'values'      => $values,
            'custom'      => $custom,
            'stats'       => Question::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all(),
            'specialties' => count(QuestionIntake::specialtyOptions()),
            'models'      => AiModelResolver::forModule('questions'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge(['questions_followup_days' => trim((string) $request->input('questions_followup_days'))]);
        EditablePrompt::normalizeRequest('questions', $request);

        $data = $request->validate([
            'questions_enabled'          => ['required', 'in:0,1'],
            'questions_min_chars'        => ['required', 'integer', 'min:10', 'max:500'],
            'questions_max_chars'        => ['required', 'integer', 'min:100', 'max:3000', 'gte:questions_min_chars'],
            'questions_unverified_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'questions_email_per_day'    => ['required', 'integer', 'min:1', 'max:20'],
            'questions_ip_per_hour'      => ['required', 'integer', 'min:1', 'max:60'],
            'questions_resend_minutes'   => ['required', 'integer', 'min:1', 'max:120'],
            'questions_resend_max'       => ['required', 'integer', 'min:0', 'max:10'],
            'questions_auto_mode'        => ['required', 'in:0,1'],
            'questions_review_sensitive' => ['required', 'in:0,1'],
            'questions_ai_model'         => ['required', Rule::in(array_keys(AiModelResolver::forModule('questions')))],
            'questions_ai_model_fallback' => ['required', Rule::in(array_merge(['none'], array_keys(AiModelResolver::forModule('questions'))))],
            'questions_rejected_retention_days' => ['required', 'integer', 'min:1', 'max:365'],
            'questions_answer_min_chars' => ['required', 'integer', 'min:20', 'max:1000'],
            'questions_answer_max_chars' => ['required', 'integer', 'min:200', 'max:10000', 'gte:questions_answer_min_chars'],
            'questions_max_answers'      => ['required', 'integer', 'min:1', 'max:20'],
            'questions_notify_window_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'questions_unanswered_days'  => ['required', 'integer', 'min:1', 'max:365'],
            'questions_public_per_page'  => ['required', 'integer', 'min:4', 'max:48'],
            'questions_public_side_max'  => ['required', 'integer', 'min:2', 'max:12'],
            'questions_followup_days'    => ['nullable', 'string', 'max:60', 'regex:/^\s*\d{1,3}(\s*[,;]\s*\d{1,3})*\s*$/'],
            'questions_followup_enabled' => ['required', 'in:0,1'],
            'questions_followup_keep_days' => ['required', 'integer', 'min:1', 'max:730'],
            ...EditablePrompt::rules('questions', $request),
        ], [
            'questions_followup_days.regex' => 'Escribe los días separados por comas, por ejemplo: 7, 15, 30.',
            'questions_max_chars.gte'       => 'El máximo de caracteres no puede ser menor que el mínimo.',
            'questions_answer_max_chars.gte' => 'El máximo de la respuesta no puede ser menor que el mínimo.',
        ], [
            'questions_min_chars' => 'Mínimo de caracteres', 'questions_max_chars' => 'Máximo de caracteres',
            'questions_unverified_hours' => 'Horas para confirmar el correo', 'questions_email_per_day' => 'Preguntas por correo al día',
            'questions_ip_per_hour' => 'Preguntas por conexión a la hora', 'questions_resend_minutes' => 'Minutos entre reenvíos',
            'questions_resend_max' => 'Reenvíos máximos', 'questions_followup_days' => 'Días de seguimiento', 'questions_followup_keep_days' => 'Días que se guarda el seguimiento',
            'questions_ai_model' => 'Modelo de IA', 'questions_ai_model_fallback' => 'Modelo de respaldo',
            'questions_rejected_retention_days' => 'Días que se guardan las rechazadas',
            'questions_answer_min_chars' => 'Mínimo de la respuesta', 'questions_answer_max_chars' => 'Máximo de la respuesta',
            'questions_max_answers' => 'Respuestas por pregunta', 'questions_notify_window_hours' => 'Horas de avisos',
            'questions_unanswered_days' => 'Días sin respuesta',
            'questions_public_per_page' => 'Preguntas por página', 'questions_public_side_max' => 'Preguntas relacionadas',
            ...EditablePrompt::attributes('questions'),
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => EditablePrompt::storeValue('questions', $key, (string) $value), 'group' => 'questions']);
            }
        });

        return redirect()->route('administrator.questions.index')->with('success', 'Configuración de «Preguntas y respuestas» guardada.');
    }
}
