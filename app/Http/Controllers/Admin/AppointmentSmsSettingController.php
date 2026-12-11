<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Appointments\AppointmentSmsSettings as Settings;
use App\Services\Appointments\SmsTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * agenda-sms: panel de los SMS de las citas (confirmación, recordatorios y reprogramación).
 * Solo guarda ajustes en la tabla `settings` (AppointmentSmsSettings); el envío vive en AppointmentSmsReminders.
 */
class AppointmentSmsSettingController extends Controller
{
    public function index(): View
    {
        return view('administrator.appointment-sms.index', [
            'values'     => Settings::values(),
            'variables'  => SmsTemplate::VARIABLES,
            'sample'     => SmsTemplate::SAMPLE,
            'leadsHuman' => array_map([SmsTemplate::class, 'humanLead'], Settings::leads()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $text = [
            'required', 'string', 'max:' . SmsTemplate::MAX_LENGTH,
            function (string $attribute, mixed $value, \Closure $fail): void {
                $unknown = SmsTemplate::unknownVariables((string) $value);
                if ($unknown !== []) {
                    $fail('Variable no válida: {' . implode('}, {', $unknown) . '}. Usa solo: '
                        . implode(', ', array_map(static fn (string $v): string => '{' . $v . '}', array_keys(SmsTemplate::VARIABLES))) . '.');
                }
            },
        ];

        $data = $request->validate([
            'confirmation_enabled' => ['nullable', 'boolean'],
            'reminder_enabled'     => ['nullable', 'boolean'],
            'reschedule_enabled'   => ['nullable', 'boolean'],
            'reminder_minutes'     => ['nullable', 'string', 'max:60'],
            'confirmation_text'    => $text,
            'reminder_text'        => $text,
            'reschedule_text'      => $text,
        ], [], [
            'confirmation_text' => 'texto de la confirmación',
            'reminder_text'     => 'texto del recordatorio',
            'reschedule_text'   => 'texto de la reprogramación',
            'reminder_minutes'  => 'minutos de aviso',
        ]);

        $rawLeads = trim((string) ($data['reminder_minutes'] ?? ''));

        if (($rawLeads !== '' || !empty($data['reminder_enabled'])) && ($error = SmsTemplate::leadsError($rawLeads))) {
            return back()->withErrors(['reminder_minutes' => $error])->withInput();
        }

        $save = [];
        foreach (Settings::KINDS as $kind) {
            $save[Settings::enabledKey($kind)] = !empty($data["{$kind}_enabled"]) ? '1' : '0';
            $save[Settings::textKey($kind)] = trim((string) $data["{$kind}_text"]);
        }
        $save[Settings::KEY_LEADS] = $rawLeads !== '' ? implode(',', SmsTemplate::parseLeads($rawLeads)) : implode(',', Settings::leads());

        Settings::save($save);

        return back()->with('success', 'Ajustes de los SMS de las citas guardados. Aplican desde ahora, también a los que ya están programados.');
    }
}
