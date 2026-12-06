<?php

namespace App\Services\Video;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Mail\PatientZoomLinkMail;
use App\Models\Appointment;
use App\Models\ZoomCreationFailure;
use App\Services\AppointmentStateManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

/**
 * ÚNICA fuente de la verdad de las salas de videollamada de las citas (igual que el motor de citas lo es para agendar).
 *
 * Todo el que necesite una sala —confirmación de la cita, la sala, cancelación, reagendamiento, reintentos, avisos del
 * proveedor— pasa por aquí. Esta clase aplica las reglas del negocio y no sabe de qué proveedor se trata: eso lo resuelve
 * VideoProviders y lo implementa cada adaptador (App\Services\Video\Contracts\VideoProvider).
 */
class VideoRoomService
{
    /** Minutos antes de la hora de fin desde los que un aviso de «sesión terminada» completa la cita. */
    public const COMPLETE_GRACE_MINUTES = 5;

    public function __construct(
        private readonly VideoProviders $providers,
        private readonly AppointmentStateManager $states,
    ) {
    }

    // ───────────────────────────── Creación ─────────────────────────────

    /**
     * Crea la sala de la cita (si aún no tiene) con el proveedor activo y la guarda. Idempotente y a prueba de carreras
     * (bloquea la fila). Devuelve true si la cita queda con sala. Puede lanzar excepción si el proveedor falla.
     */
    public function provision(Appointment $appointment): bool
    {
        return (bool) DB::transaction(function () use ($appointment) {
            $fresh = $appointment->newQuery()->lockForUpdate()->find($appointment->id);

            if (!$fresh) {
                return false;
            }

            // Otra petición (doctor, paciente, cola) pudo crearla mientras tanto
            if ($fresh->zoom_meeting_id) {
                return true;
            }

            $room = $this->providers->active()->createRoom($this->requestFor($fresh));

            if (!$room) {
                return false;
            }

            $this->persist($fresh, $room);
            RoomFailures::clear((int) $fresh->id);

            return true;
        });
    }

    /**
     * Después de confirmar una cita virtual: crea su sala. Si falla deja el reintento programado (ProcessPendingZoomMeetings)
     * en vez de dejar a la cita sin sala y sin rastro.
     */
    public function ensureRoom(Appointment $appointment): void
    {
        if (!$this->isVirtual($appointment) || $appointment->zoom_meeting_id || RoomFailures::exists((int) $appointment->id)) {
            return;
        }

        try {
            if (!$this->provision($appointment)) {
                RoomFailures::record((int) $appointment->id, 'El proveedor de video no devolvió datos de la sala.', 'pending');
            }
        } catch (Throwable $e) {
            Log::error('Error crítico creando la sala de video en post-confirmación: ' . $e->getMessage(), ['appointment_id' => $appointment->id]);
            $this->safely(fn () => RoomFailures::record((int) $appointment->id, $e->getMessage(), 'pending'));
        }

        $appointment->refresh();
    }

    /**
     * Una persona llegó a la sala de una cita que no tiene sala: se intenta crear al vuelo si la cita lo permite.
     * Devuelve el motivo: recovered | unpaid | cancelled | completed | expired | not_virtual | throttled | failed
     */
    public function recover(Appointment $appointment): string
    {
        $status = $this->raw($appointment->status);
        if ($status === AppointmentStatus::CANCELLED->value) return 'cancelled';
        if ($status === AppointmentStatus::COMPLETED->value) return 'completed';

        if (!$this->isVirtual($appointment)) return 'not_virtual';

        if ($this->raw($appointment->payment_status) !== PaymentStatus::PAID->value) return 'unpaid';

        if (now($this->tz())->greaterThan($this->endsAt($appointment))) return 'expired';

        // Enfriamiento: si falló hace menos de 60 s no se vuelve a golpear al proveedor
        $cooldownKey = "video_room_recover_cooldown_{$appointment->id}";
        if (Cache::has($cooldownKey)) return 'throttled';

        try {
            if ($this->provision($appointment)) {
                Log::info("VideoRoomService: sala recuperada al vuelo (Cita ID {$appointment->id}).");

                return 'recovered';
            }

            $this->safely(fn () => RoomFailures::record((int) $appointment->id, 'El proveedor de video no devolvió datos de la sala.'));
        } catch (Throwable $e) {
            Log::error("VideoRoomService: no se pudo recuperar la sala (Cita ID {$appointment->id}): " . $e->getMessage());
            $this->safely(fn () => RoomFailures::record((int) $appointment->id, $e->getMessage()));
        }

        Cache::put($cooldownKey, true, 60);

        return 'failed';
    }

    /**
     * Reintenta las salas que fallaron (lo programa ProcessPendingZoomMeetings cada 10 min). Hasta 5 intentos por cita;
     * al superarlos queda «failed» y una alerta de log para atención manual.
     */
    public function retryPending(): void
    {
        $pendientes = ZoomCreationFailure::where('status', 'pending')
            ->where('attempts', '<', 5)
            ->with('appointment.patient.user')
            ->get();

        foreach ($pendientes as $fallo) {
            // Reserva atómica: si otra ejecución ya tomó el registro, este update afecta 0 filas y se salta
            $reserved = ZoomCreationFailure::where('id', $fallo->id)
                ->where('status', 'pending')
                ->update(['status' => 'processing', 'attempts' => $fallo->attempts + 1]);

            if ($reserved === 0) {
                continue;
            }

            $fallo->refresh();
            $appointment = $fallo->appointment;

            if (!$appointment) {
                $fallo->update(['status' => 'failed', 'last_error' => $this->stamp('Cita no encontrada.')]);
                continue;
            }

            try {
                // Una cita que ya no necesita sala no se recupera: no se crea nada ni se escribe al paciente
                $estado = $this->raw($appointment->status);
                if (in_array($estado, ['cancelled', 'expired', 'completed', 'no_show'], true)) {
                    $fallo->update(['status' => 'failed', 'last_error' => $this->stamp("Cita en estado {$estado}: no requiere sala de video.")]);
                    continue;
                }

                if ($appointment->zoom_meeting_id) {
                    $fallo->update(['status' => 'completed', 'last_error' => $this->stamp('La cita ya tenía sala.')]);
                    continue;
                }

                if ($this->provision($appointment)) {
                    $appointment->refresh();

                    $correo = $appointment->patient?->user?->email;
                    if ($correo) {
                        Mail::to($correo)->queue(new PatientZoomLinkMail($appointment, $appointment->meeting_link, $appointment->meeting_link_password));
                    } else {
                        Log::warning("Sala recuperada pero el paciente no tiene correo (Ref: {$appointment->reference}).");
                    }

                    $fallo->update(['status' => 'completed', 'last_error' => $this->stamp('Sala creada y enviada con éxito en reintento #' . $fallo->attempts)]);
                } else {
                    // Sin éxito pero sin excepción: vuelve a pending para la próxima corrida
                    $fallo->update(['status' => 'pending', 'last_error' => $this->stamp('El proveedor devolvió una respuesta vacía.')]);
                }
            } catch (Throwable $e) {
                Log::error("Error reintentando la sala de video (Ref: {$appointment->reference}): " . $e->getMessage());
                $fallo->update(['status' => 'pending', 'last_error' => $this->stamp('Excepción: ' . $e->getMessage())]);
            }

            if ($fallo->attempts >= 5 && $fallo->status !== 'completed') {
                $fallo->update(['status' => 'failed']);
                Log::alert("La cita con referencia {$appointment->reference} superó los 5 intentos de crear su sala de video y requiere atención manual.");
            }
        }
    }

    // ───────────────────────────── Entrada a la sala ─────────────────────────────

    /** ¿La persona es el doctor dueño de la cita? Solo él entra como anfitrión (appointments.doctor_id referencia doctors.id). */
    public function isHost(Appointment $appointment, $user): bool
    {
        return ($user->role === 'doctor' || (method_exists($user, 'hasRole') && $user->hasRole('doctor')))
            && $user->doctor
            && (int) $user->doctor->id === (int) $appointment->doctor_id;
    }

    /** Datos que la página de la sala necesita para que esta persona entre. Lanza excepción si ningún proveedor gestiona la sala. */
    public function entry(Appointment $appointment, $user): array
    {
        $roomId   = (string) $appointment->zoom_meeting_id;
        $provider = $this->providers->forRoom($roomId);

        if (!$provider) {
            throw new RuntimeException("Ningún proveedor de video gestiona la sala «{$roomId}» (cita {$appointment->id}).");
        }

        return $provider->entry($appointment, $user, $this->isHost($appointment, $user));
    }

    /** Marca que la consulta empezó (primera persona dentro). Idempotente. */
    public function markStarted(int $appointmentId): void
    {
        Appointment::where('id', $appointmentId)
            ->where(fn ($q) => $q->where('zoom_started', false)->orWhereNull('zoom_started'))
            ->update(['zoom_started' => true]);
    }

    // ───────────────────────────── Cierre, cancelación y reagendamiento ─────────────────────────────

    /** Cierra la sala en vivo SIN tocar el estado de la cita (lo usa el listener de «cita completada»). */
    public function close(Appointment $appointment): bool
    {
        $roomId   = (string) $appointment->zoom_meeting_id;
        $provider = $this->providers->forRoom($roomId);

        return $provider ? $provider->endRoom($roomId) : false;
    }

    /** El doctor (o el paciente al terminar la hora) finaliza la consulta: cierra la sala y, si el proveedor lo requiere, completa la cita. */
    public function end(Appointment $appointment): bool
    {
        $roomId   = (string) $appointment->zoom_meeting_id;
        $provider = $this->providers->forRoom($roomId);

        if (!$provider) {
            return false;
        }

        $closed = $provider->endRoom($roomId);

        if ($closed && $provider->completesWhenHostEnds()) {
            try {
                $this->complete($appointment);
            } catch (Throwable $e) {
                Log::error("VideoRoomService: no se pudo completar la cita {$appointment->id} tras finalizar la sala: " . $e->getMessage());
            }
        }

        return $closed;
    }

    /** Elimina una sala (cita cancelada). Una sala que ningún proveedor reconoce no tiene nada que borrar. */
    public function release(string $roomId): bool
    {
        $provider = $this->providers->forRoom($roomId);

        return $provider ? $provider->deleteRoom($roomId) : true;
    }

    /** La cita cambió de horario: ajusta la sala. Si el proveedor la recreó, guarda los datos nuevos sin disparar el observer. null si falló. */
    public function syncSchedule(Appointment $appointment): ?array
    {
        $roomId   = (string) $appointment->zoom_meeting_id;
        $provider = $this->providers->forRoom($roomId);

        if (!$provider) {
            return null;
        }

        $result = $provider->updateRoom($roomId, $this->requestFor($appointment));

        if ($result && ($result['action'] ?? '') === 'recreated') {
            $appointment->updateQuietly($this->columnsFor($result));
        }

        return $result;
    }

    // ───────────────────────────── Avisos del proveedor ─────────────────────────────

    /** Aplica un aviso ya verificado por el proveedor ('started' | 'ended') a la cita que corresponde. */
    public function onProviderEvent(string $providerKey, array $event): void
    {
        $provider = $this->providers->get($providerKey);
        $roomId   = (string) ($event['room_id'] ?? '');
        $id       = $provider && $roomId !== '' ? $provider->appointmentIdFromRoom($roomId) : null;

        if (!$id) {
            Log::info("VideoRoomService: aviso «{$event['type']}» sin sala reconocible; queda para el cierre automático por hora de fin.");

            return;
        }

        // El id de sala debe coincidir con el guardado en la cita (no basta con que «se parezca»)
        $appointment = Appointment::where('id', $id)->where('zoom_meeting_id', $roomId)->first();

        if (!$appointment) {
            return;
        }

        if ($event['type'] === 'started') {
            $this->markStarted($id);

            return;
        }

        if ($event['type'] === 'ended' && $this->shouldComplete($appointment)) {
            $this->complete($appointment);
        }
    }

    /**
     * ¿Un aviso de «sala terminada» debe completar la cita? Solo si está confirmada y ya casi llegó (o pasó) su hora de fin.
     * Antes la sala pudo quedar vacía un momento (el doctor recargó la página) y la cita no debe cerrarse sola: el cierre
     * anticipado lo hace el doctor con «Finalizar consulta».
     */
    public function shouldComplete(Appointment $appointment, ?Carbon $now = null): bool
    {
        if ($this->raw($appointment->status) !== 'confirmed') {
            return false;
        }

        $now = ($now ?? now($this->tz()))->copy()->setTimezone($this->tz());

        return $now->greaterThanOrEqualTo($this->endsAt($appointment)->subMinutes(self::COMPLETE_GRACE_MINUTES));
    }

    /**
     * Confirmada → completada, por la única puerta de estados (AppointmentStateManager): valida, audita y dispara
     * AppointmentCompleted (cierre de sala, liquidaciones…). Devuelve false si la cita no se puede completar todavía.
     */
    public function complete(Appointment $appointment, string $reason = 'Consulta virtual finalizada'): bool
    {
        if ($this->raw($appointment->status) !== 'confirmed') {
            return false;
        }

        try {
            $this->states->transitionTo($appointment, AppointmentStatus::COMPLETED, $reason, ['completed_at' => now()], 'system');
        } catch (\InvalidArgumentException $e) {
            Log::info("VideoRoomService: la cita {$appointment->id} no se completó: " . $e->getMessage());

            return false;
        }

        Log::info("VideoRoomService: cita Ref: {$appointment->reference} completada.");

        return true;
    }

    // ───────────────────────────── Utilidades ─────────────────────────────

    public function isVirtual(Appointment $appointment): bool
    {
        $appointment->loadMissing(['service', 'address']);

        return ($appointment->service?->type === 'virtual') || ($appointment->address?->type === 'virtual');
    }

    /** Qué se le pide al proveedor para esta cita. Si el horario ya empezó, el inicio es «ahora + 1 min» (Zoom exige un start_time vigente). */
    private function requestFor(Appointment $appointment): array
    {
        $tz    = $this->tz();
        $start = $this->startsAt($appointment);

        if ($start->isPast()) {
            $start = now($tz)->addMinute();
        }

        return [
            'appointment_id' => (int) $appointment->id,
            'reference'      => (string) $appointment->reference,
            'topic'          => "Telemedicina_Ref: {$appointment->reference}",
            'start'          => $start->toIso8601String(),
            'duration'       => (int) $appointment->duration,
        ];
    }

    /** Columnas de la cita para una sala. El modelo cifra meeting_link, zoom_start_url y meeting_link_password. */
    private function columnsFor(array $room): array
    {
        return [
            'zoom_meeting_id'       => $room['room_id'],
            'meeting_link'          => $room['url_patient'],
            'zoom_start_url'        => $room['url_partner'],
            'meeting_link_password' => ($room['password'] ?? '') ?: null,
        ];
    }

    private function persist(Appointment $appointment, array $room): void
    {
        $appointment->update($this->columnsFor($room));
    }

    private function startsAt(Appointment $appointment): Carbon
    {
        return Carbon::parse($appointment->date->format('Y-m-d') . ' ' . $appointment->start_time, $this->tz());
    }

    private function endsAt(Appointment $appointment): Carbon
    {
        return $this->startsAt($appointment)->addMinutes((int) $appointment->duration);
    }

    private function tz(): string
    {
        return config('app.timezone', 'America/Bogota');
    }

    private function raw(mixed $value): string
    {
        return $value instanceof \BackedEnum ? (string) $value->value : (string) $value;
    }

    private function stamp(string $text): string
    {
        return '[' . now()->toDateTimeString() . '] ' . $text;
    }

    private function safely(callable $fn): void
    {
        try {
            $fn();
        } catch (Throwable $e) {
            Log::error('VideoRoomService: no se pudo registrar el fallo de la sala: ' . $e->getMessage());
        }
    }
}
