<?php

declare(strict_types=1);

namespace App\Services\Availability;

use App\Models\Schedule;
use App\Services\ColombiaHolidayService;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Carga de la base de datos los datos que necesita el calculador, con un número FIJO de consultas
 * (no depende de cuántos días se consulten). Es la única parte del módulo que toca la base de datos.
 */
final class AvailabilityLoader
{
    public function load(AvailabilityQuery $query, DateTimeImmutable $from, DateTimeImmutable $to): AvailabilityData
    {
        $doctorIds = $this->approvedDoctorIds($query->doctorIds, $query->clinicId);

        if ($doctorIds === []) {
            return AvailabilityData::empty();
        }

        $schedules = $this->schedules($query, $doctorIds);

        if ($schedules === []) {
            return AvailabilityData::empty();
        }

        $addressIds = array_values(array_unique(array_column($schedules, 'address_id')));
        $addressClinics = $this->addressClinics($addressIds);
        $durations = $this->durations($query, $addressIds);

        // Si se pidió un servicio, solo cuentan las sedes donde ese servicio se ofrece.
        if ($query->serviceId !== null) {
            $schedules = array_values(array_filter($schedules, fn (array $s) => isset($durations[$s['address_id']])));

            if ($schedules === []) {
                return AvailabilityData::empty();
            }
        }

        return new AvailabilityData(
            schedules: $schedules,
            absences: $this->absences($doctorIds, $from, $to),
            appointments: $this->appointments($query, $doctorIds, $from, $to),
            settings: $this->settings($schedules, $addressClinics),
            durations: $durations,
            holidays: $this->holidays($from, $to),
            addressClinics: $addressClinics,
        );
    }

    /**
     * Médicos que se pueden reservar: aprobados y activos. En el contexto de una clínica, además
     * deben ser miembros aprobados de esa clínica y la clínica debe estar aprobada y activa.
     *
     * @return int[]
     */
    private function approvedDoctorIds(array $doctorIds, ?int $clinicId = null): array
    {
        $builder = DB::table('doctors')
            ->whereIn('doctors.id', $doctorIds)
            ->where('doctors.validation_status', 'approved')
            ->where('doctors.active', true);

        if ($clinicId !== null) {
            $builder
                ->whereExists(fn ($member) => $member->selectRaw('1')
                    ->from('clinic_doctor')
                    ->whereColumn('clinic_doctor.doctor_id', 'doctors.id')
                    ->where('clinic_doctor.clinic_id', $clinicId)
                    ->where('clinic_doctor.status', 'approved'))
                ->whereExists(fn ($clinic) => $clinic->selectRaw('1')
                    ->from('clinics')
                    ->where('clinics.id', $clinicId)
                    ->where('clinics.validation_status', 'approved')
                    ->where('clinics.active', true));
        }

        return $builder
            ->pluck('doctors.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** Horarios activos de sedes reservables, respetando el tenant. */
    private function schedules(AvailabilityQuery $query, array $doctorIds): array
    {
        return Schedule::query()
            ->where('is_active', true)
            ->whereIn('doctor_id', $doctorIds)
            ->when($query->addressId, fn ($builder) => $builder->where('address_id', $query->addressId))
            ->whereHas('address', function ($address) use ($query) {
                $address->bookable();

                $query->clinicId === null
                    ? $address->whereNull('clinic_id')
                    : $address->where('clinic_id', $query->clinicId);
            })
            ->get(['doctor_id', 'address_id', 'day', 'start_time', 'end_time'])
            ->map(fn (Schedule $schedule) => [
                'doctor_id' => (int) $schedule->doctor_id,
                'address_id' => (int) $schedule->address_id,
                'day' => (int) $schedule->day,
                // Valores crudos de la columna TIME (el modelo los convierte en fechas de hoy).
                'start' => (string) $schedule->getRawOriginal('start_time'),
                'end' => (string) $schedule->getRawOriginal('end_time'),
            ])
            ->all();
    }

    /**
     * Ausencias expandidas por fecha. Una ausencia con horas aplica esa franja CADA día del rango.
     */
    private function absences(array $doctorIds, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $rows = DB::table('unavailabilities')
            ->whereIn('doctor_id', $doctorIds)
            ->whereDate('start_date', '<=', $to->format('Y-m-d'))
            ->whereDate('end_date', '>=', $from->format('Y-m-d'))
            ->get();

        $absences = [];

        foreach ($rows as $row) {
            $first = max($row->start_date, $from->format('Y-m-d'));
            $last = min($row->end_date, $to->format('Y-m-d'));

            for ($day = new DateTimeImmutable($first); $day->format('Y-m-d') <= $last; $day = $day->modify('+1 day')) {
                $absences[] = [
                    'doctor_id' => (int) $row->doctor_id,
                    'address_id' => $row->address_id !== null ? (int) $row->address_id : null,
                    'date' => $day->format('Y-m-d'),
                    'start' => $row->start_time,
                    'end' => $row->end_time,
                ];
            }
        }

        return $absences;
    }

    /**
     * Citas que ocupan al doctor, en CUALQUIER sede: confirmadas, completadas y las pendientes
     * que aún retienen el turno (menos de `pending_hold_minutes` desde que se crearon, o ya pagadas).
     */
    private function appointments(AvailabilityQuery $query, array $doctorIds, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        // created_at se guarda en la zona de la aplicación: se compara con now() de Laravel, no con el reloj del negocio.
        $holdCutoff = now()->subMinutes(\App\Services\Appointments\BookingSettings::int('pending_hold_minutes'))->toDateTimeString();
        $now = now()->toDateTimeString();

        return DB::table('appointments')
            ->whereIn('doctor_id', $doctorIds)
            ->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->when($query->excludeAppointmentId, fn ($builder) => $builder->where('id', '!=', $query->excludeAppointmentId))
            ->where(function ($builder) use ($holdCutoff, $now) {
                $builder->whereIn('status', ['confirmed', 'completed'])
                    ->orWhere(function ($pending) use ($holdCutoff, $now) {
                        // Pendiente retiene el turno si: ya pagó, o tiene vencimiento de pago vigente (payment_expires_at),
                        // o (citas anteriores, sin vencimiento) se creó hace menos de `pending_hold_minutes`.
                        $pending->where('status', 'pending')
                            ->where(fn ($hold) => $hold->where('payment_status', 'paid')
                                ->orWhere('payment_expires_at', '>', $now)
                                ->orWhere(fn ($legacy) => $legacy->whereNull('payment_expires_at')->where('created_at', '>=', $holdCutoff)));
                    });
            })
            ->get(['doctor_id', 'date', 'start_time', 'end_time', 'clinic_id'])
            ->map(fn ($row) => [
                'doctor_id' => (int) $row->doctor_id,
                'date' => substr((string) $row->date, 0, 10),
                'start' => (string) $row->start_time,
                'end' => (string) $row->end_time,
                'clinic_id' => $row->clinic_id !== null ? (int) $row->clinic_id : null,
            ])
            ->all();
    }

    /**
     * Política de cada doctor+sede: en una sede de clínica manda la de la clínica; en una particular, la del doctor.
     * Solo se incluyen los valores que existen; el calculador pone los por defecto.
     */
    private function settings(array $schedules, array $addressClinics): array
    {
        $addressClinic = collect($addressClinics);
        $doctorSettings = DB::table('doctor_settings')
            ->whereIn('doctor_id', array_values(array_unique(array_column($schedules, 'doctor_id'))))
            ->get()
            ->keyBy('doctor_id');

        $clinicIds = $addressClinic->filter()->unique()->values();
        $clinicSettings = $clinicIds->isEmpty()
            ? collect()
            : DB::table('clinic_settings')->whereIn('clinic_id', $clinicIds)->get()->keyBy('clinic_id');

        $settings = [];

        foreach ($schedules as $schedule) {
            $key = $schedule['doctor_id'] . ':' . $schedule['address_id'];

            if (isset($settings[$key])) {
                continue;
            }

            $clinicId = $addressClinic[$schedule['address_id']] ?? null;
            $row = $clinicId ? $clinicSettings->get($clinicId) : $doctorSettings->get($schedule['doctor_id']);

            $settings[$key] = array_filter([
                'min_notice_hours' => $this->nullableInt(data_get($row, 'min_notice_hours')),
                'max_advance_days' => $this->nullableInt(data_get($row, 'max_advance_days')),
                'buffer_minutes' => $this->nullableInt(data_get($row, 'buffer_time_minutes')),
                'max_per_day' => $this->nullableInt(data_get($row, 'max_appointments_per_day')),
                'attends_holidays' => $this->nullableInt(data_get($row, 'attends_holidays')),
            ], fn ($value) => $value !== null);
        }

        return $settings;
    }

    /** Duración por sede: la del servicio pedido o, sin servicio, la MENOR de la sede. */
    private function durations(AvailabilityQuery $query, array $addressIds): array
    {
        return DB::table('address_service')
            ->whereIn('address_id', $addressIds)
            ->when($query->serviceId, fn ($builder) => $builder->where('service_id', $query->serviceId))
            ->groupBy('address_id')
            ->selectRaw('address_id, MIN(duration) as duration')
            ->pluck('duration', 'address_id')
            ->map(fn ($minutes) => (int) $minutes)
            ->filter(fn (int $minutes) => $minutes > 0)
            ->all();
    }

    private function holidays(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        if (method_exists(ColombiaHolidayService::class, 'getHolidaysBetween')) {
            return ColombiaHolidayService::getHolidaysBetween(CarbonImmutable::instance($from), CarbonImmutable::instance($to));
        }

        $holidays = [];

        for ($year = (int) $from->format('Y'); $year <= (int) $to->format('Y'); $year++) {
            $holidays += ColombiaHolidayService::getHolidays($year);
        }

        return $holidays;
    }

    /** addressId => clinicId (null = sede particular). */
    private function addressClinics(array $addressIds): array
    {
        return DB::table('addresses')->whereIn('id', $addressIds)->pluck('clinic_id', 'id')
            ->map(fn ($clinicId) => $clinicId !== null ? (int) $clinicId : null)
            ->all();
    }

    private function nullableInt(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}