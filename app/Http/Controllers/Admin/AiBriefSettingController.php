<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppointmentAiBrief;
use App\Models\Setting;
use App\Services\AiModels\AiModelResolver;
use App\Services\AiPrompts\EditablePrompt;
use App\Services\AppointmentBrief\BriefSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Panel de la orientación IA para el médico. El administrador ve SOLO contadores y ajustes:
 * nunca el contenido de una orientación ni el motivo de consulta de un paciente.
 */
class AiBriefSettingController extends Controller
{
    public function index()
    {
        $since = now()->subDays(30);

        $counts = AppointmentAiBrief::query()
            ->where('created_at', '>=', $since)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $tokens = (int) AppointmentAiBrief::where('created_at', '>=', $since)->sum(DB::raw('coalesce(tokens_in,0) + coalesce(tokens_out,0)'));

        $lastErrors = AppointmentAiBrief::query()
            ->where('status', 'failed')
            ->whereNotNull('error')
            ->latest('updated_at')
            ->limit(5)
            ->get(['error', 'updated_at']);

        $stored = Setting::where('group', 'ai_brief')->pluck('value', 'key')->all();
        [$values, $custom] = EditablePrompt::forAdmin('ai_brief', $stored, array_merge(config('ai_prompts.defaults.ai_brief'), $stored));

        $fallback = BriefSettings::fallbackModel();

        return view('administrator.ai-brief.index', [
            'enabled'     => BriefSettings::get(BriefSettings::KEY_ENABLED, '0') === '1',
            'hasKey'      => BriefSettings::hasApiKey(),
            'enabledAt'   => BriefSettings::enabledAt(),
            'emailArea'   => BriefSettings::emailArea(),
            'model'       => BriefSettings::model(),
            'fallback'    => $fallback ?? '',
            'fallbackKeyMissing' => $fallback !== null && !BriefSettings::hasKeyForModel($fallback),
            'providers'   => BriefSettings::providersText(),
            'modelOptions' => AiModelResolver::forModule('ai_brief'),
            'counts'      => $counts,
            'tokens'      => $tokens,
            'lastErrors'  => $lastErrors,
            'values'       => $values,
            'custom'       => $custom,
        ]);
    }

    public function update(Request $request)
    {
        EditablePrompt::normalizeRequest('ai_brief', $request);

        $data = $request->validate([
            'enabled'    => ['nullable', 'boolean'],
            'email_area' => ['nullable', 'boolean'],
            'model'      => ['required', Rule::in(array_keys(AiModelResolver::forModule('ai_brief')))],
            'model_fallback' => ['nullable', Rule::in(array_keys(AiModelResolver::forModule('ai_brief')))],
            ...EditablePrompt::rules('ai_brief', $request),
        ], [], EditablePrompt::attributes('ai_brief'));

        $wasEnabled = BriefSettings::get(BriefSettings::KEY_ENABLED, '0') === '1';
        $enable = (bool) ($data['enabled'] ?? false);

        if ($enable && !BriefSettings::hasKeyForModel($data['model'])) {
            return back()->with('error', 'No hay clave de ' . BriefSettings::providerLabel($data['model']) . ' configurada: no se puede encender la orientación IA con ese modelo.');
        }

        if ($enable && !$wasEnabled) {
            // Solo las citas creadas desde este momento vieron el aviso al paciente.
            BriefSettings::set(BriefSettings::KEY_ENABLED_AT, now()->format('Y-m-d H:i:s'));
        }

        BriefSettings::set(BriefSettings::KEY_ENABLED, $enable ? '1' : '0');
        BriefSettings::set(BriefSettings::KEY_EMAIL_AREA, !empty($data['email_area']) ? '1' : '0');
        BriefSettings::set(BriefSettings::KEY_MODEL, $data['model']);
        BriefSettings::set(BriefSettings::KEY_MODEL_FALLBACK, BriefSettings::resolveFallback($data['model_fallback'] ?? null, $data['model']) ?? '');

        foreach (array_keys(EditablePrompt::rules('ai_brief')) as $key) {
            BriefSettings::set($key, EditablePrompt::storeValue('ai_brief', $key, (string) ($data[$key] ?? '')));
        }

        return back()->with('success', 'Ajustes de la orientación IA guardados.');
    }
}
