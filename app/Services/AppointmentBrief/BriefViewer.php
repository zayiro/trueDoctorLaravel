<?php

declare(strict_types=1);

namespace App\Services\AppointmentBrief;

use App\Jobs\GenerateAppointmentAiBrief;
use App\Models\Appointment;
use App\Models\AppointmentAiBrief;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Único punto de lectura de la orientación IA. Solo el médico tratante de ESA cita la ve:
 * el administrador, la clínica, la recepción y otros médicos no.
 */
final class BriefViewer
{
    /** @var array<int,bool> */
    private static array $doneCache = [];

    /** ¿Mostrar el atajo «Orientación IA» en la agenda del médico para esta cita? */
    public static function visibleFor(Appointment $appointment): bool
    {
        $user = auth()->user();
        if (!$user || $user->role !== 'doctor') {
            return false;
        }

        $doctorId = $user->doctor?->id;
        if (!$doctorId || (int) $appointment->doctor_id !== (int) $doctorId) {
            return false;
        }

        $id = (int) $appointment->id;

        return self::$doneCache[$id] ??= AppointmentAiBrief::where('appointment_id', $id)->where('status', 'done')->exists();
    }

    /**
     * Estado para el bloque de la ficha de consulta.
     *
     * @return array{state:string,data:?array,motivo:string,generated_at:mixed}|null  null = no mostrar nada
     */
    public static function forDoctor(int $appointmentId, Doctor $doctor, Patient $patient): ?array
    {
        $appointment = Appointment::find($appointmentId);

        if (!$appointment
            || (int) $appointment->doctor_id !== (int) $doctor->id
            || (int) $appointment->patient_id !== (int) $patient->id) {
            return null;
        }

        $status = $appointment->status instanceof \BackedEnum ? $appointment->status->value : (string) $appointment->status;
        if (!in_array($status, ['confirmed', 'completed'], true)) {
            return null;
        }

        $motivo = BriefText::stripAudit($appointment->notes);
        $brief = AppointmentAiBrief::where('appointment_id', $appointment->id)->first();

        if (!$brief) {
            // Red de seguridad: si por cualquier camino la cita no quedó en cola, se pide una sola vez (sin correo).
            if (BriefEligibility::passes($appointment) && Cache::add('ai-brief-request:' . $appointment->id, 1, 120)) {
                try {
                    GenerateAppointmentAiBrief::dispatch((int) $appointment->id, false);
                } catch (Throwable $e) {
                    Log::warning('ai_brief.dispatch_failed', ['appointment_id' => $appointment->id, 'error' => class_basename($e)]);

                    return null;
                }

                return ['state' => 'pending', 'data' => null, 'motivo' => $motivo, 'generated_at' => null];
            }

            return null;
        }

        return match ($brief->status) {
            'done'    => ['state' => 'ready', 'data' => $brief->content, 'motivo' => $motivo, 'generated_at' => $brief->generated_at],
            'pending' => [
                'state' => $brief->updated_at && $brief->updated_at->lt(now()->subMinutes(15)) ? 'failed' : 'pending',
                'data' => null, 'motivo' => $motivo, 'generated_at' => null,
            ],
            'failed'  => ['state' => 'failed', 'data' => null, 'motivo' => $motivo, 'generated_at' => null],
            default   => null, // skipped: el motivo no era médico, no hay nada que mostrar
        };
    }
}
