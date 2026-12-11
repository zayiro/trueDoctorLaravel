<?php

declare(strict_types=1);

namespace App\Services\Appointments;

use App\Jobs\SendAppointmentSms;
use App\Models\Appointment;
use Illuminate\Support\Str;

/**
 * agenda-sms: ÚNICA puerta de los SMS de una cita (confirmación, recordatorios y reprogramación).
 *
 *  - Quien confirma la cita (AppointmentFinalizer) llama a onConfirmed().
 *  - Quien cambia su fecha u hora (AppointmentObserver, sea paciente, médico, clínica o admin) llama a onRescheduled().
 *  - Cada SMS sale en un trabajo (SendAppointmentSms) que, al ejecutarse, vuelve a preguntar aquí si todavía corresponde
 *    (messageFor): si la cita se canceló o cambió de horario, o el administrador apagó ese aviso, no se envía.
 *    Por eso nadie tiene que "buscar y borrar" trabajos viejos de la cola.
 *
 * Textos, tiempos e interruptores: AppointmentSmsSettings (panel del admin).
 */
final class AppointmentSmsReminders
{
    /** La cita acaba de quedar confirmada: SMS de confirmación y recordatorios. */
    public function onConfirmed(Appointment $appointment): void
    {
        $this->dispatchNow($appointment, AppointmentSmsSettings::KIND_CONFIRMATION);
        $this->scheduleReminders($appointment);
    }

    /** La cita cambió de fecha u hora: aviso de reprogramación y recordatorios nuevos (los viejos se descartan solos). */
    public function onRescheduled(Appointment $appointment): void
    {
        $this->dispatchNow($appointment, AppointmentSmsSettings::KIND_RESCHEDULE);
        $this->scheduleReminders($appointment);
    }

    /** Un recordatorio por cada tiempo configurado que todavía no haya pasado. */
    public function scheduleReminders(Appointment $appointment): void
    {
        if (!AppointmentSmsSettings::enabled(AppointmentSmsSettings::KIND_REMINDER)) {
            return;
        }

        $start = $appointment->starts_at;
        $signature = $this->signature($appointment);

        foreach (AppointmentSmsSettings::leads() as $minutes) {
            $at = $start->copy()->subMinutes($minutes);

            if ($at->isFuture()) {
                SendAppointmentSms::dispatch((int) $appointment->id, AppointmentSmsSettings::KIND_REMINDER, $signature, $minutes)->delay($at);
            }
        }
    }

    /**
     * Teléfono y texto que hay que enviar AHORA, o null si ese SMS ya no corresponde.
     *
     * @return array{phone: string, text: string}|null
     */
    public function messageFor(Appointment $appointment, string $kind, string $signature, int $minutes = 0): ?array
    {
        if (!in_array($kind, AppointmentSmsSettings::KINDS, true) || !AppointmentSmsSettings::enabled($kind)) {
            return null;
        }

        if ($kind === AppointmentSmsSettings::KIND_REMINDER && !in_array($minutes, AppointmentSmsSettings::leads(), true)) {
            return null; // el administrador quitó ese tiempo después de programarlo
        }

        $status = $appointment->status instanceof \BackedEnum ? $appointment->status->value : (string) $appointment->status;
        $allowed = $kind === AppointmentSmsSettings::KIND_CONFIRMATION ? ['confirmed', 'pending'] : ['confirmed'];

        if (!in_array($status, $allowed, true) || $signature !== $this->signature($appointment) || !$appointment->starts_at->isFuture()) {
            return null;
        }

        $phone = trim((string) $appointment->patient?->phone);
        if ($phone === '') {
            return null;
        }

        $name = Str::of((string) ($appointment->patient?->user?->name ?: 'Paciente'))->trim()->before(' ')->title()->ascii()->toString();

        return [
            'phone' => $phone,
            'text'  => SmsTemplate::render(AppointmentSmsSettings::text($kind), [
                'nombre'     => $name,
                'fecha'      => $appointment->starts_at->format('d/m/Y'),
                'hora'       => $appointment->starts_at->format('h:i A'),
                'referencia' => (string) $appointment->reference,
                'cuando'     => SmsTemplate::humanLead($minutes),
            ]),
        ];
    }

    /** Huella del horario de la cita: si cambia, los SMS programados para el horario anterior se descartan. */
    public function signature(Appointment $appointment): string
    {
        return $appointment->date->format('Y-m-d') . '|' . substr((string) $appointment->start_time, 0, 5);
    }

    private function dispatchNow(Appointment $appointment, string $kind): void
    {
        if (AppointmentSmsSettings::enabled($kind)) {
            SendAppointmentSms::dispatch((int) $appointment->id, $kind, $this->signature($appointment));
        }
    }
}
