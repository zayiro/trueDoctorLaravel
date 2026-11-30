<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppointmentAiBrief;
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

        return view('administrator.ai-brief.index', [
            'enabled'     => BriefSettings::get(BriefSettings::KEY_ENABLED, '0') === '1',
            'hasKey'      => BriefSettings::hasApiKey(),
            'enabledAt'   => BriefSettings::enabledAt(),
            'emailArea'   => BriefSettings::emailArea(),
            'model'       => BriefSettings::model(),
            'modelOptions' => BriefSettings::MODEL_OPTIONS,
            'counts'      => $counts,
            'tokens'      => $tokens,
            'lastErrors'  => $lastErrors,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'enabled'    => ['nullable', 'boolean'],
            'email_area' => ['nullable', 'boolean'],
            'model'      => ['required', Rule::in(array_keys(BriefSettings::MODEL_OPTIONS))],
        ]);

        $wasEnabled = BriefSettings::get(BriefSettings::KEY_ENABLED, '0') === '1';
        $enable = (bool) ($data['enabled'] ?? false);

        if ($enable && !BriefSettings::hasApiKey()) {
            return back()->with('error', 'No hay clave de OpenAI configurada: no se puede encender la orientación IA.');
        }

        if ($enable && !$wasEnabled) {
            // Solo las citas creadas desde este momento vieron el aviso al paciente.
            BriefSettings::set(BriefSettings::KEY_ENABLED_AT, now()->format('Y-m-d H:i:s'));
        }

        BriefSettings::set(BriefSettings::KEY_ENABLED, $enable ? '1' : '0');
        BriefSettings::set(BriefSettings::KEY_EMAIL_AREA, !empty($data['email_area']) ? '1' : '0');
        BriefSettings::set(BriefSettings::KEY_MODEL, $data['model']);

        return back()->with('success', 'Ajustes de la orientación IA guardados.');
    }
}
