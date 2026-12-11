<?php

declare(strict_types=1);

namespace App\Services\Appointments;

use App\Models\Appointment;
use App\Models\Setting;
use DateTimeZone;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * agenda-ajustes: ÚNICA fuente de los valores de agenda que antes estaban escritos en el código o en config/booking.php.
 *
 * Se guardan en la tabla `settings` (grupo `booking`) y se editan en Administración → Ajustes de agenda.
 * Los valores por defecto son los de siempre: no cambia nada hasta que el administrador lo decida.
 *
 * También resuelve de quién son los ajustes de una cita (clínica o médico) en UN solo sitio.
 */
final class BookingSettings
{
    public const GROUP = 'booking';
    private const PREFIX = 'booking_';
    private const CACHE_KEY = 'booking_settings.v1';

    public const SECTION_TIME = 'Zona horaria';
    public const SECTION_HOLD = 'Reservas pendientes de pago';
    public const SECTION_NEW_OWNERS = 'Valores iniciales de médicos y clínicas nuevos';
    public const SECTION_PATIENT = 'Cambios del paciente';
    public const SECTION_LINKS = 'Citas creadas por el médico o la clínica';
    public const SECTION_CLOSURE = 'Cierre de citas';

    /**
     * Todo en un solo lugar: valor por defecto, límites y textos de la pantalla.
     *
     * @var array<string, array{section:string, label:string, help:string, unit:string, default:string, min?:int, max?:int}>
     */
    public const FIELDS = [
        'timezone' => [
            'section' => self::SECTION_TIME, 'label' => 'Zona horaria del negocio', 'unit' => '', 'default' => 'America/Bogota',
            'help' => 'Todas las reglas de la agenda (horarios, anticipación, plazos) se evalúan en esta zona. Cámbiala solo si el negocio opera en otra.',
        ],
        'pending_hold_minutes' => [
            'section' => self::SECTION_HOLD, 'label' => 'Cuánto se guarda un turno sin pagar', 'unit' => 'minutos', 'default' => '120', 'min' => 10, 'max' => 1440,
            'help' => 'Una cita virtual sin pagar retiene el turno este tiempo; después se libera para otro paciente (nunca más allá del inicio de la cita).',
        ],
        'min_payment_window_minutes' => [
            'section' => self::SECTION_HOLD, 'label' => 'Tiempo mínimo para pagar en reservas de último minuto', 'unit' => 'minutos', 'default' => '10', 'min' => 1, 'max' => 120,
            'help' => 'Si la cita es muy pronto, igual se le da al paciente al menos este tiempo para alcanzar a pagar.',
        ],
        'next_slot_window_days' => [
            'section' => self::SECTION_HOLD, 'label' => 'Días hacia adelante para buscar el «próximo turno»', 'unit' => 'días', 'default' => '30', 'min' => 1, 'max' => 180,
            'help' => 'Hasta cuántos días adelante se busca el primer turno libre que se muestra en la búsqueda.',
        ],
        'default_min_notice_hours' => [
            'section' => self::SECTION_NEW_OWNERS, 'label' => 'Anticipación mínima para reservar', 'unit' => 'horas', 'default' => '2', 'min' => 0, 'max' => 168,
            'help' => 'Cuántas horas antes de la cita se puede reservar. Cada médico o clínica la ajusta en su configuración; este valor es el inicial y el de respaldo.',
        ],
        'default_max_advance_days' => [
            'section' => self::SECTION_NEW_OWNERS, 'label' => 'Hasta cuántos días adelante se puede reservar', 'unit' => 'días', 'default' => '30', 'min' => 1, 'max' => 365,
            'help' => 'Horizonte de la agenda. Valor inicial y de respaldo.',
        ],
        'default_buffer_minutes' => [
            'section' => self::SECTION_NEW_OWNERS, 'label' => 'Descanso entre citas', 'unit' => 'minutos', 'default' => '0', 'min' => 0, 'max' => 240,
            'help' => 'Tiempo libre entre una cita y la siguiente. Valor inicial y de respaldo.',
        ],
        'fallback_duration_minutes' => [
            'section' => self::SECTION_NEW_OWNERS, 'label' => 'Duración de respaldo de una cita', 'unit' => 'minutos', 'default' => '20', 'min' => 5, 'max' => 240,
            'help' => 'Solo se usa si una sede no tiene la duración del servicio configurada.',
        ],
        'default_cancellation_notice_hours' => [
            'section' => self::SECTION_NEW_OWNERS, 'label' => 'Aviso mínimo para cancelar', 'unit' => 'horas', 'default' => '2', 'min' => 0, 'max' => 168,
            'help' => 'Horas antes de la cita hasta las que el paciente puede cancelar o reprogramar. Valor inicial y de respaldo.',
        ],
        'max_patient_reschedules' => [
            'section' => self::SECTION_PATIENT, 'label' => 'Reprogramaciones permitidas al paciente por cita', 'unit' => 'veces', 'default' => '2', 'min' => 0, 'max' => 10,
            'help' => 'Pasado este número, el paciente debe contactar a soporte. El médico y la clínica no tienen este límite.',
        ],
        'payment_link_hours' => [
            'section' => self::SECTION_LINKS, 'label' => 'Vigencia del enlace de pago', 'unit' => 'horas', 'default' => '24', 'min' => 1, 'max' => 168,
            'help' => 'Cuánto dura el enlace de pago de una cita que crea el médico o la clínica (nunca más allá de la hora de la cita).',
        ],
        'payment_link_min_minutes' => [
            'section' => self::SECTION_LINKS, 'label' => 'Anticipación mínima para enviar un enlace de pago', 'unit' => 'minutos', 'default' => '30', 'min' => 0, 'max' => 720,
            'help' => 'Si falta menos que esto para la cita, no se permite enviar enlace de pago (se usa «pago en consulta» u otra hora).',
        ],
        'closure_notice_minutes' => [
            'section' => self::SECTION_CLOSURE, 'label' => 'Aviso al médico de una cita que terminó y sigue sin cerrar', 'unit' => 'minutos', 'default' => '60', 'min' => 5, 'max' => 1440,
            'help' => 'Pasado este tiempo desde la hora de fin, si nadie entró a la sala (virtual) o nadie marcó la cita (presencial), se avisa una sola vez al médico y a la clínica, y la cita aparece en «Citas por cerrar».',
        ],
    ];

    /** @var array<string,string>|null */
    private static ?array $memo = null;

    /** Hasta cuándo vale lo leído en este proceso (los workers de colas viven horas: no deben quedarse con valores viejos). */
    private static int $memoUntil = 0;

    // ------------------------------------------------------------------ lectura

    /** Todos los valores (guardados o por defecto). @return array<string,string> */
    public static function values(): array
    {
        if (self::$memo !== null && time() < self::$memoUntil) {
            return self::$memo;
        }

        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, fn (): array => self::readStored());
        } catch (Throwable) {
            $stored = self::readStoredSafe();
        }

        $values = [];
        foreach (self::FIELDS as $key => $field) {
            $raw = is_array($stored) ? ($stored[$key] ?? null) : null;
            $values[$key] = self::valid($key, $raw) ? (string) $raw : $field['default'];
        }

        self::$memoUntil = time() + 30;

        return self::$memo = $values;
    }

    public static function get(string $key): string
    {
        return self::values()[$key] ?? (self::FIELDS[$key]['default'] ?? '');
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    /** Zona horaria del negocio. Nunca falla: si el valor no es válido, la de siempre. */
    public static function timezone(): string
    {
        return self::get('timezone');
    }

    /**
     * Ajustes de la cita: los de la clínica si la cita es de una clínica, y si no, los del médico.
     * ÚNICA definición de esa regla (reagendar, cancelar y el observer de citas preguntan aquí).
     */
    public static function ownerSettings(Appointment $appointment): ?object
    {
        return $appointment->clinic_id
            ? $appointment->clinic?->settings
            : $appointment->doctor?->settings;
    }

    /** Política de cancelación del paciente. @return array{allowed: bool, notice_hours: int} */
    public static function cancellationPolicy(Appointment $appointment): array
    {
        $settings = self::ownerSettings($appointment);

        return [
            'allowed'      => (bool) ($settings->allow_patient_cancellation ?? true),
            'notice_hours' => (int) ($settings->cancellation_notice_hours ?? self::int('default_cancellation_notice_hours')),
        ];
    }

    // ---------------------------------------------------------------- escritura

    /** @param array<string,string|int> $data clave corta => valor ya validado */
    public static function save(array $data): void
    {
        foreach ($data as $key => $value) {
            if (isset(self::FIELDS[$key]) && self::valid($key, $value)) {
                Setting::updateOrCreate(['key' => self::PREFIX . $key], ['value' => (string) $value, 'group' => self::GROUP]);
            }
        }

        self::forget();
    }

    /** Olvida lo leído (se llama al guardar; útil también en pruebas). */
    public static function forget(): void
    {
        self::$memo = null;

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // sin caché: no pasa nada, la próxima lectura va a la base de datos
        }
    }

    /** ¿El valor cumple las reglas de ese ajuste? */
    public static function valid(string $key, mixed $value): bool
    {
        $field = self::FIELDS[$key] ?? null;

        if ($field === null || $value === null || is_array($value) || is_object($value)) {
            return false;
        }

        $value = trim((string) $value);

        if ($key === 'timezone') {
            return in_array($value, DateTimeZone::listIdentifiers(), true);
        }

        return preg_match('/^\d{1,6}$/', $value) === 1
            && (int) $value >= $field['min']
            && (int) $value <= $field['max'];
    }

    // ----------------------------------------------------------------- privado

    /** @return array<string,string> */
    private static function readStored(): array
    {
        $keys = array_map(static fn (string $k): string => self::PREFIX . $k, array_keys(self::FIELDS));
        $rows = Setting::query()->whereIn('key', $keys)->pluck('value', 'key')->all();

        $out = [];
        foreach ($rows as $key => $value) {
            $out[substr((string) $key, strlen(self::PREFIX))] = (string) $value;
        }

        return $out;
    }

    /** @return array<string,string> */
    private static function readStoredSafe(): array
    {
        try {
            return self::readStored();
        } catch (Throwable) {
            return [];
        }
    }
}
