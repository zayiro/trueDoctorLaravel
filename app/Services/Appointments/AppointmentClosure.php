<?php

declare(strict_types=1);

namespace App\Services\Appointments;

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentNeedsClosureNotification;
use App\Services\Video\VideoRoomService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Qué se hace con una cita confirmada cuya hora ya terminó. ÚNICA definición (la usan el comando programado
 * `appointments:complete-expired` y la pantalla «Citas por cerrar» del administrador).
 *
 *  - Virtual, pagada y con alguien que SÍ entró a la sala (zoom_started) → se completa sola, por la única puerta
 *    de la sala: VideoRoomService::complete (valida, audita, dispara AppointmentCompleted y cierra la sala).
 *  - Virtual en la que NADIE entró, o presencial → NO se cierra sola: queda «en revisión». Se avisa una sola vez al
 *    médico (y a la clínica, si es de clínica) y aparece en la lista del administrador. Mientras siga confirmada no
 *    cuenta como atendida ni entra a las liquidaciones: la decide una persona (completar, no asistió o cancelar).
 *
 * «Ya terminó» es Appointment::ends_at: usa end_time y la zona horaria de ESA cita (no la del servidor).
 */
final class AppointmentClosure
{
    public const SKIP     = 'skip';      // no está confirmada
    public const WAIT     = 'wait';      // todavía no termina
    public const COMPLETE = 'complete';  // se completa sola
    public const REVIEW   = 'review';    // la revisa una persona

    public function __construct(private readonly VideoRoomService $rooms)
    {
    }

    public function classify(Appointment $appointment, ?Carbon $now = null): string
    {
        $status = $appointment->status instanceof \BackedEnum ? (string) $appointment->status->value : (string) $appointment->status;

        if ($status !== 'confirmed') {
            return self::SKIP;
        }

        if (($now ?? now())->lessThan($appointment->ends_at)) {
            return self::WAIT;
        }

        if ($appointment->isVirtual() && (bool) $appointment->zoom_started && !$appointment->isAwaitingPayment()) {
            return self::COMPLETE;
        }

        return self::REVIEW;
    }

    /** Por qué una cita quedó en revisión (texto para el médico y para la pantalla del administrador). */
    public function reviewReason(Appointment $appointment): string
    {
        if (!$appointment->isVirtual()) {
            return 'Presencial: nadie la marcó como atendida ni como «no asistió»';
        }

        if ($appointment->isAwaitingPayment()) {
            return 'Virtual sin el pago confirmado';
        }

        return 'Virtual: nadie entró a la sala';
    }

    /** Citas confirmadas que ya terminaron y esperan a una persona. @return Collection<int, Appointment> */
    public function reviewList(?Carbon $now = null): Collection
    {
        $now = $now ?? now();

        return $this->candidates($now)->filter(fn (Appointment $a) => $this->classify($a, $now) === self::REVIEW)->values();
    }

    /**
     * Completa las que corresponde y avisa de las que quedan en revisión.
     *
     * @return array{completed:int, review:int, notified:int, failed:int}
     */
    public function run(?Carbon $now = null, bool $dryRun = false): array
    {
        $now = $now ?? now();
        $out = ['completed' => 0, 'review' => 0, 'notified' => 0, 'failed' => 0];

        foreach ($this->candidates($now) as $appointment) {
            $kind = $this->classify($appointment, $now);

            if ($kind === self::COMPLETE) {
                if ($dryRun) {
                    $out['completed']++;
                    continue;
                }

                try {
                    $appointment->refresh(); // otra ruta (aviso de la sala, el médico) pudo cerrarla mientras tanto

                    if ($this->classify($appointment, $now) !== self::COMPLETE) {
                        continue;
                    }

                    $this->rooms->complete($appointment, 'Cita virtual completada automáticamente al terminar su horario')
                        ? $out['completed']++
                        : $out['failed']++;
                } catch (Throwable $e) {
                    $out['failed']++;
                    Log::warning('Cita terminada no completada', ['appointment_id' => $appointment->id, 'error' => $e->getMessage()]);
                }
            } elseif ($kind === self::REVIEW) {
                $out['review']++;

                if (!$dryRun) {
                    $out['notified'] += $this->notifyOnce($appointment, $now);
                }
            }
        }

        return $out;
    }

    /** @return Collection<int, Appointment> */
    private function candidates(Carbon $now): Collection
    {
        return Appointment::query()
            ->where('status', 'confirmed')
            ->whereDate('date', '<=', $now->copy()->addDay()->toDateString()) // un día de margen por las zonas horarias
            ->with(['service', 'address', 'doctor.user', 'clinic.user'])
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();
    }

    /** Un solo aviso por persona y por cita, cuando ya pasó el tiempo de gracia (Ajustes de agenda). */
    private function notifyOnce(Appointment $appointment, Carbon $now): int
    {
        $grace = BookingSettings::int('closure_notice_minutes');

        if ($now->lessThan($appointment->ends_at->copy()->addMinutes($grace))) {
            return 0;
        }

        $users = [];
        foreach ([$appointment->doctor?->user, $appointment->clinic_id ? $appointment->clinic?->user : null] as $user) {
            if ($user instanceof User && !isset($users[$user->id])) {
                $users[$user->id] = $user;
            }
        }

        $sent = 0;
        foreach ($users as $user) {
            if ($this->alreadyNotified($user, $appointment)) {
                continue;
            }

            try {
                $user->notify(new AppointmentNeedsClosureNotification($appointment, $this->reviewReason($appointment)));
                $sent++;
            } catch (Throwable $e) {
                Log::warning('closure.notify_failed', ['appointment_id' => $appointment->id, 'error' => $e->getMessage()]);
            }
        }

        return $sent;
    }

    private function alreadyNotified(User $user, Appointment $appointment): bool
    {
        return DB::table('notifications')
            ->where('type', AppointmentNeedsClosureNotification::class)
            ->where('notifiable_id', $user->id)
            ->where('data', 'like', '%"appointment_id":' . (int) $appointment->id . ',%')
            ->exists();
    }
}
