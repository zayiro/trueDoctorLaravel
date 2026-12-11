<?php

declare(strict_types=1);

namespace App\Services\Appointments;

use App\Models\Setting;
use Throwable;

/**
 * agenda-sms: ajustes de los SMS de las citas (tabla `settings`, grupo appointment_sms).
 * Se administran en /admin/appointment-sms. Los valores por defecto son los de siempre: no cambia nada hasta que el administrador lo decida.
 */
final class AppointmentSmsSettings
{
    public const GROUP = 'appointment_sms';

    public const KIND_CONFIRMATION = 'confirmation';
    public const KIND_REMINDER = 'reminder';
    public const KIND_RESCHEDULE = 'reschedule';
    public const KINDS = [self::KIND_CONFIRMATION, self::KIND_REMINDER, self::KIND_RESCHEDULE];

    public const KEY_LEADS = 'appointment_sms_reminder_minutes';

    private const DEFAULTS = [
        'appointment_sms_confirmation_enabled' => '1',
        'appointment_sms_confirmation_text'    => 'Hola {nombre}, tu cita medica en OpenDoctor quedo agendada para el {fecha} a las {hora}. Nos vemos pronto.',
        'appointment_sms_reminder_enabled'     => '1',
        self::KEY_LEADS                        => '20',
        'appointment_sms_reminder_text'        => 'Recordatorio: Tu cita medica en OpenDoctor {referencia} inicia en {cuando}.',
        'appointment_sms_reschedule_enabled'   => '1',
        'appointment_sms_reschedule_text'      => 'Hola {nombre}, tu cita medica en OpenDoctor {referencia} fue reprogramada para el {fecha} a las {hora}.',
    ];

    public static function enabledKey(string $kind): string
    {
        return "appointment_sms_{$kind}_enabled";
    }

    public static function textKey(string $kind): string
    {
        return "appointment_sms_{$kind}_text";
    }

    /** Todos los valores (guardados o por defecto) con una sola consulta. @return array<string,string> */
    public static function values(): array
    {
        $stored = [];

        try {
            $stored = Setting::query()->whereIn('key', array_keys(self::DEFAULTS))->pluck('value', 'key')->all();
        } catch (Throwable) {
            // sin base de datos: se usan los valores por defecto
        }

        $values = self::DEFAULTS;
        foreach ($stored as $key => $value) {
            if ($value !== null && trim((string) $value) !== '') {
                $values[$key] = (string) $value;
            }
        }

        return $values;
    }

    public static function enabled(string $kind): bool
    {
        return (self::values()[self::enabledKey($kind)] ?? '0') === '1';
    }

    public static function text(string $kind): string
    {
        return self::values()[self::textKey($kind)] ?? '';
    }

    /** Minutos antes de la cita en que sale el recordatorio, de mayor a menor. @return int[] */
    public static function leads(): array
    {
        $leads = SmsTemplate::parseLeads(self::values()[self::KEY_LEADS]);

        return $leads !== [] ? $leads : SmsTemplate::parseLeads(self::DEFAULTS[self::KEY_LEADS]);
    }

    /** @param array<string,string> $data clave de ajuste => valor ya validado */
    public static function save(array $data): void
    {
        foreach ($data as $key => $value) {
            if (array_key_exists($key, self::DEFAULTS)) {
                Setting::updateOrCreate(['key' => $key], ['value' => (string) $value, 'group' => self::GROUP]);
            }
        }
    }
}
