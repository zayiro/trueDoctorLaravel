<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Campana para el médico o la clínica: una cita terminó y sigue sin cerrar (la manda AppointmentClosure, una sola vez). */
class AppointmentNeedsClosureNotification extends Notification
{
    use Queueable;

    public function __construct(protected $appointment, protected string $reason)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $date = $this->appointment->starts_at->format('d/m/Y');
        $time = $this->appointment->starts_at->format('g:i A');
        $ref  = $this->appointment->reference;

        $route = ($notifiable->role ?? null) === 'clinic' ? 'partner.clinic.appointments.index' : 'partner.appointments.index';

        return [
            'appointment_id' => $this->appointment->id, // debe ir primero: el aviso único se busca por esta clave
            'reference'      => $ref,
            'title'          => 'Cita sin cerrar',
            'message'        => "La cita {$ref} del {$date} a las {$time} ya terminó y sigue sin cerrar ({$this->reason}). "
                . 'Márcala como completada o como «no asistió», o cancélala: mientras siga abierta no cuenta como atendida ni entra a tus liquidaciones.',
            'action_url'     => route($route, ['date' => $this->appointment->starts_at->format('Y-m-d')], false),
        ];
    }
}
