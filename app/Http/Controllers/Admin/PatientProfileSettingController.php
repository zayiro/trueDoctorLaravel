<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\PatientAiReport;
use App\Models\PatientConsent;
use App\Models\PatientProfileReminder;
use App\Models\Setting;
use App\Services\Patients\PatientProfileReminderService;
use App\Services\Patients\PatientProfileScore;
use App\Services\AiModels\AiModelResolver;
use App\Services\AiPrompts\EditablePrompt;
use App\Services\Consents\ConsentService;
use App\Services\Patients\PatientProfileSettings as S;
use App\Services\PatientReport\PatientReportSettings as R;
use App\Services\PatientReport\PatientReportUsage;
use Illuminate\Http\Request;

/** Pesos por sección, umbral, recordatorios y informe con IA del perfil clínico del paciente. */
class PatientProfileSettingController extends Controller
{
    public function index()
    {
        $weights = [];
        foreach (PatientProfileScore::SECTIONS as $key => $def) {
            $weights[$key] = ['label' => $def['label'], 'value' => S::weight($key), 'default' => $def['weight']];
        }

        $since = now()->subDays(30);
        $stats = [
            'periodic'     => PatientProfileReminder::where('kind', PatientProfileReminder::KIND_PERIODIC)->where('sent_at', '>=', $since)->count(),
            'pre'          => PatientProfileReminder::where('kind', PatientProfileReminder::KIND_PRE_APPOINTMENT)->where('sent_at', '>=', $since)->count(),
            'unsubscribed' => Patient::whereNotNull('profile_reminders_unsubscribed_at')->count(),
            'patients'     => Patient::count(),
        ];

        $stored = Setting::where('group', 'patient_report')->pluck('value', 'key')->all();
        [$values, $custom] = EditablePrompt::forAdmin('patient_report', $stored, array_merge(config('ai_prompts.defaults.patient_report'), $stored));

        return view('administrator.patient-profile.index', [
            'threshold'   => S::threshold(),
            'weights'     => $weights,
            'aiAnnounced' => S::aiReportAnnounced(),
            'values'      => $values,
            'custom'      => $custom,
            'reminders'   => [
                'enabled'     => S::remindersEnabled(),
                'per_month'   => S::remindersPerMonth(),
                'min_days'    => S::remindersMinDays(),
                'first_after' => S::remindersFirstAfterDays(),
                'max_total'   => S::remindersMaxTotal(),
                'stop'        => S::remindersStopPercent(),
                'per_run'     => S::remindersPerRun(),
                'pre_enabled' => S::preAppointmentEnabled(),
                'pre_hours'   => S::preAppointmentHours(),
            ],
            'stats'       => $stats,
            'report'      => [
                'enabled'       => R::enabled(),
                'min_days'      => R::minDays(),
                'per_run'       => R::perRun(),
                'keep'          => R::keepVersions(),
                'max_histories' => R::maxHistories(),
                'refresh_hours' => R::refreshHours(),
                'options'       => AiModelResolver::examOptions(),
                'primary'       => R::modelSetting('primary'),
                'fallback'      => R::modelSetting('fallback'),
                'now_primary'   => AiModelResolver::examModel('report', 'primary'),
                'now_fallback'  => AiModelResolver::examModel('report', 'fallback'),
                'lab_primary'   => AiModelResolver::examModel('lab', 'primary'),
                'lab_fallback'  => AiModelResolver::examModel('lab', 'fallback'),
                'usage'         => PatientReportUsage::summary(30),
                'accepted'      => PatientConsent::active()->where('type', ConsentService::AI_REPORT)->distinct()->count('patient_id'),
                'stored'        => PatientAiReport::where('status', 'done')->distinct()->count('patient_id'),
                'files_max'      => R::filesMax(),
                'files_images'   => R::filesMaxImages(),
                'files_accepted' => PatientConsent::active()->where('type', ConsentService::AI_REPORT_FILES)->distinct()->count('patient_id'),
                'files_read'     => \App\Models\PatientAttachmentExtract::where('status', 'done')->where('generated_at', '>=', now()->subDays(30))->count(),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $rules = [
            'threshold'    => ['required', 'integer', 'min:1', 'max:100'],
            'ai_announced' => ['nullable', 'boolean'],
            'reminders_enabled'     => ['nullable', 'boolean'],
            'reminders_per_month'   => ['required', 'integer', 'min:1', 'max:8'],
            'reminders_min_days'    => ['required', 'integer', 'min:1', 'max:60'],
            'reminders_first_after' => ['required', 'integer', 'min:0', 'max:60'],
            'reminders_max_total'   => ['required', 'integer', 'min:0', 'max:100'],
            'reminders_stop'        => ['required', 'integer', 'min:50', 'max:100'],
            'reminders_per_run'     => ['required', 'integer', 'min:1', 'max:1000'],
            'pre_enabled'           => ['nullable', 'boolean'],
            'pre_hours'             => ['required', 'integer', 'min:1', 'max:168'],
        ];
        $rules += R::adminRules();
        $rules += EditablePrompt::rules('patient_report', $request);
        foreach (array_keys(PatientProfileScore::SECTIONS) as $key) {
            $rules["weights.$key"] = ['required', 'integer', 'min:0', 'max:100'];
        }
        EditablePrompt::normalizeRequest('patient_report', $request);

        $data = $request->validate($rules, [], EditablePrompt::attributes('patient_report'));

        if (array_sum($data['weights']) <= 0) {
            return back()->withInput()->with('error', 'Al menos una sección debe tener peso mayor que 0.');
        }

        S::set(S::KEY_THRESHOLD, (string) (int) $data['threshold']);
        foreach ($data['weights'] as $key => $w) {
            S::set(S::WEIGHT_PREFIX . $key, (string) (int) $w);
        }
        S::set(S::KEY_AI_ANNOUNCED, !empty($data['ai_announced']) ? '1' : '0');

        S::set(S::KEY_REMINDERS_ENABLED, !empty($data['reminders_enabled']) ? '1' : '0');
        S::set(S::KEY_REMINDERS_PER_MONTH, (string) (int) $data['reminders_per_month']);
        S::set(S::KEY_REMINDERS_MIN_DAYS, (string) (int) $data['reminders_min_days']);
        S::set(S::KEY_REMINDERS_FIRST_AFTER_DAYS, (string) (int) $data['reminders_first_after']);
        S::set(S::KEY_REMINDERS_MAX_TOTAL, (string) (int) $data['reminders_max_total']);
        S::set(S::KEY_REMINDERS_STOP_PERCENT, (string) (int) $data['reminders_stop']);
        S::set(S::KEY_REMINDERS_PER_RUN, (string) (int) $data['reminders_per_run']);
        S::set(S::KEY_PRE_ENABLED, !empty($data['pre_enabled']) ? '1' : '0');
        S::set(S::KEY_PRE_HOURS, (string) (int) $data['pre_hours']);
        R::saveAdmin($data);

        foreach (array_keys(EditablePrompt::rules('patient_report')) as $key) {
            R::set($key, EditablePrompt::storeValue('patient_report', $key, (string) ($data[$key] ?? '')));
        }
        PatientProfileScore::flush();
        \Illuminate\Support\Facades\Cache::forget('ai-model-alerts'); // el aviso de modelos del dashboard se recalcula

        return back()->with('success', 'Ajustes del perfil del paciente guardados.');
    }
}
