<?php

declare(strict_types=1);

namespace App\Services\Scheduling;

use App\Models\Address;
use App\Models\Appointment;
use App\Models\Schedule;
use App\Support\Tz;
use App\Support\Weekdays;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * ÚNICA puerta para crear, cambiar y apagar bloques horarios semanales (tabla schedules).
 * La usan el consultorio particular, la clínica y el administrador; los controladores solo
 * leen el formulario, llaman aquí y muestran el resultado.
 *
 * Reglas:
 *  - Un bloque no puede cruzarse con otro del mismo doctor y del mismo tipo de sede (ver SlotOverlapChecker).
 *  - Un bloque con citas agendadas no se apaga ni se acorta: primero hay que reagendar a los pacientes.
 *  - Cada operación es todo o nada y bloquea la fila del doctor (el mismo candado de las reservas),
 *    así que una cita nueva no puede colarse mientras se revisa.
 *
 * Todo error de regla sale como ScheduleBlockException con un mensaje listo para el usuario.
 */
final class ScheduleBlocks
{
    /**
     * Crea un bloque por cada día. Devuelve cuántos creó.
     *
     * @param array<int, array{0:?string, 1:?string}> $times día ISO (1-7) => [inicio, fin] en 'HH:MM' o 'HH:MM:SS'
     *
     * @throws ScheduleBlockException
     */
    public function create(Address $address, int $doctorId, array $times): int
    {
        if ($times === []) {
            throw new ScheduleBlockException('Debes seleccionar al menos un día de la semana.');
        }

        return DB::transaction(function () use ($address, $doctorId, $times): int {
            $this->lockDoctor($doctorId);

            $created = 0;

            foreach ($times as $day => $range) {
                $day = (int) $day;

                if (!Weekdays::isValid($day)) {
                    throw new ScheduleBlockException('Uno de los días seleccionados no es válido.');
                }

                [$start, $end] = $this->validRange($day, $range[0] ?? null, $range[1] ?? null);

                $conflict = SlotOverlapChecker::scheduleConflict($doctorId, $day, $start, $end, (string) $address->type);

                if ($conflict !== null) {
                    throw new ScheduleBlockException($this->conflictMessage($day, $start, $end, $conflict, $address));
                }

                Schedule::create([
                    'address_id' => $address->id,
                    'doctor_id' => $doctorId,
                    'clinic_id' => $address->clinic_id,
                    'day' => $day,
                    'start_time' => $start,
                    'end_time' => $end,
                    'is_active' => true,
                ]);

                $created++;
            }

            return $created;
        });
    }

    /**
     * Guarda los cambios de varios bloques de una sede a la vez (pantalla «Editar horarios en lote»).
     * Todo o nada: si un bloque no se puede cambiar, no se guarda ninguno.
     *
     * @param array<int|string, array{start:?string, end:?string, active:bool}> $rows id del bloque => nuevos valores
     *
     * @throws ScheduleBlockException
     */
    public function update(Address $address, array $rows): void
    {
        DB::transaction(function () use ($address, $rows): void {
            $ids = array_map('intval', array_keys($rows));

            $doctorIds = Schedule::query()
                ->where('address_id', $address->id)
                ->whereIn('id', $ids)
                ->pluck('doctor_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->sort()
                ->values();

            foreach ($doctorIds as $doctorId) {
                $this->lockDoctor($doctorId);
            }

            $schedules = Schedule::query()
                ->where('address_id', $address->id)
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $plan = [];

            foreach ($rows as $id => $row) {
                $schedule = $schedules->get((int) $id);

                if ($schedule === null) {
                    continue;
                }

                [$start, $end] = $this->validRange((int) $schedule->day, $row['start'] ?? null, $row['end'] ?? null);

                $plan[] = ['schedule' => $schedule, 'start' => $start, 'end' => $end, 'active' => (bool) ($row['active'] ?? false)];
            }

            // Primero lo que apaga o reduce y al final lo que amplía: dos bloques que se intercambian el espacio
            // en el mismo guardado no se estorban entre sí.
            usort($plan, fn (array $a, array $b) => $this->expands($a) <=> $this->expands($b));

            foreach ($plan as $item) {
                $this->apply($address, $item['schedule'], $item['start'], $item['end'], $item['active']);
            }
        });
    }

    /**
     * Apaga un bloque (el horario deja de ofrecerse). No borra la fila.
     *
     * @throws ScheduleBlockException si tiene citas agendadas.
     */
    public function disable(Schedule $schedule): void
    {
        DB::transaction(function () use ($schedule): void {
            $this->lockDoctor((int) $schedule->doctor_id);

            $fresh = Schedule::query()->whereKey($schedule->id)->lockForUpdate()->first();

            if ($fresh === null || !$fresh->is_active) {
                return;
            }

            $this->assertNoAppointments($fresh, null, null, 'No se puede quitar el bloque de ' . $this->label($fresh));

            $fresh->update(['is_active' => false]);
        });
    }

    /**
     * Citas futuras y activas de ese bloque que se quedarían sin horario si el bloque se apaga
     * (sin $newStart/$newEnd) o se cambia a otro rango.
     *
     * @return Collection<int, Appointment>
     */
    public function affectedAppointments(Schedule $schedule, ?string $newStart = null, ?string $newEnd = null): Collection
    {
        $now = Carbon::now(Tz::business());
        $today = $now->toDateString();
        $nowTime = $now->format('H:i:s');

        $query = Appointment::query()
            ->where('address_id', $schedule->address_id)
            ->where('doctor_id', $schedule->doctor_id)
            ->whereRaw('DAYOFWEEK(date) = ?', [Weekdays::mysqlDayOfWeek((int) $schedule->day)])
            ->whereIn('status', ['confirmed', 'pending'])
            // Futuras: otro día, o hoy pero que aún no terminan.
            ->where(fn ($when) => $when->where('date', '>', $today)
                ->orWhere(fn ($todayOnly) => $todayOnly->where('date', $today)->where('end_time', '>', $nowTime)))
            // Que caigan dentro del bloque actual.
            ->where('start_time', '<', $schedule->end_time)
            ->where('end_time', '>', $schedule->start_time);

        if ($newStart !== null && $newEnd !== null) {
            // Solo las que quedarían fuera del rango nuevo.
            $query->where(fn ($outside) => $outside->where('start_time', '<', $newStart)->orWhere('end_time', '>', $newEnd));
        }

        return $query->with('patient.user')->orderBy('date')->orderBy('start_time')->get();
    }

    // ------------------------------------------------------------------ interno

    private function apply(Address $address, Schedule $schedule, string $start, string $end, bool $active): void
    {
        $wasActive = (bool) $schedule->is_active;
        $label = $this->label($schedule);

        if (!$active) {
            if ($wasActive) {
                $this->assertNoAppointments($schedule, null, null, "No se puede desactivar el bloque de {$label}");
                $schedule->update(['is_active' => false]);
            }

            return;
        }

        $changed = $start !== $schedule->start_time || $end !== $schedule->end_time;

        if ($wasActive && !$changed) {
            return;
        }

        if ($wasActive) {
            $this->assertNoAppointments($schedule, $start, $end, "No se puede cambiar el horario del bloque de {$label}");
        }

        $conflict = SlotOverlapChecker::scheduleConflict(
            (int) $schedule->doctor_id,
            (int) $schedule->day,
            $start,
            $end,
            (string) $address->type,
            (int) $schedule->id
        );

        if ($conflict !== null) {
            throw new ScheduleBlockException($this->conflictMessage((int) $schedule->day, $start, $end, $conflict, $address));
        }

        $schedule->update(['start_time' => $start, 'end_time' => $end, 'is_active' => true]);
    }

    /** ¿El cambio amplía el bloque (o lo vuelve a encender)? Esos se procesan al final. */
    private function expands(array $item): int
    {
        /** @var Schedule $schedule */
        $schedule = $item['schedule'];

        if (!$item['active']) {
            return 0;
        }

        if (!$schedule->is_active) {
            return 1;
        }

        return ($item['start'] >= $schedule->start_time && $item['end'] <= $schedule->end_time) ? 0 : 1;
    }

    /**
     * @return array{0:string, 1:string} inicio y fin en 'HH:MM:SS'
     *
     * @throws ScheduleBlockException
     */
    private function validRange(int $day, ?string $start, ?string $end): array
    {
        $dayName = Weekdays::name($day);
        $start = SlotOverlapChecker::normalizeTime($start);
        $end = SlotOverlapChecker::normalizeTime($end);

        if ($start === null || $end === null) {
            throw new ScheduleBlockException("En {$dayName} falta la hora de inicio o de fin, o no es válida. Usa el formato HH:MM.");
        }

        if ($start >= $end) {
            throw new ScheduleBlockException("En {$dayName} la hora de inicio (" . substr($start, 0, 5) . ') debe ser anterior a la de fin (' . substr($end, 0, 5) . ').');
        }

        return [$start, $end];
    }

    private function assertNoAppointments(Schedule $schedule, ?string $newStart, ?string $newEnd, string $prefix): void
    {
        $affected = $this->affectedAppointments($schedule, $newStart, $newEnd);

        if ($affected->isEmpty()) {
            return;
        }

        $first = $affected->first();
        $when = Carbon::parse($first->date)->format('d/m/Y') . ' a las ' . Carbon::parse((string) $first->start_time)->format('g:i A');
        $count = $affected->count();

        throw new ScheduleBlockException(
            "{$prefix}: hay {$count} " . ($count === 1 ? 'cita agendada' : 'citas agendadas') . " en ese horario (la primera, el {$when}). Reagéndalas o cancélalas primero.",
            $affected
        );
    }

    private function conflictMessage(int $day, string $start, string $end, Schedule $conflict, Address $target): string
    {
        $where = match (true) {
            (int) $conflict->address_id === (int) $target->id => 'en esta sede',
            (int) ($conflict->address?->clinic_id ?? 0) === (int) ($target->clinic_id ?? 0) => 'en la sede «' . ($conflict->address?->name ?? 'otra sede') . '»',
            default => 'en otra de sus agendas',
        };

        return 'Conflicto el ' . mb_strtolower(Weekdays::name($day)) . ': el rango ' . substr($start, 0, 5) . ' a ' . substr($end, 0, 5)
            . ' se cruza con un bloque del especialista de ' . substr((string) $conflict->start_time, 0, 5) . ' a ' . substr((string) $conflict->end_time, 0, 5)
            . " {$where}. Dos bloques presenciales (o dos virtuales) no pueden coincidir.";
    }

    private function label(Schedule $schedule): string
    {
        return Weekdays::name((int) $schedule->day) . ' ' . substr((string) $schedule->start_time, 0, 5) . ' a ' . substr((string) $schedule->end_time, 0, 5);
    }

    /** Mismo candado que usan las reservas: mientras se cambia la agenda no entra una cita nueva. */
    private function lockDoctor(int $doctorId): void
    {
        DB::table('doctors')->where('id', $doctorId)->lockForUpdate()->first();
    }
}
