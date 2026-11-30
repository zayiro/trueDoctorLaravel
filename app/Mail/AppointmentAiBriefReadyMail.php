<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso al médico: la cita tiene orientación IA en su panel. NUNCA lleva el contenido clínico ni datos del paciente;
 * como mucho, un área general de una lista cerrada (si el administrador lo activó y el tema no es sensible).
 */
class AppointmentAiBriefReadyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Appointment $appointment, public ?string $area = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Orientación IA disponible para tu cita - Ref: ' . $this->appointment->reference);
    }

    public function content(): Content
    {
        $a = $this->appointment;
        $when = Carbon::parse($a->date->format('Y-m-d') . ' ' . $a->start_time);

        return new Content(
            view: 'emails.appointments.ai-brief-ready',
            with: [
                'doctorName' => (string) ($a->doctor?->user?->name ?? ''),
                'reference'  => (string) $a->reference,
                'dateText'   => $when->translatedFormat('d \d\e F, Y'),
                'timeText'   => $when->format('g:i A'),
                'area'       => $this->area,
                'url'        => route('partner.patients.show', [$a->patient_id, $a->reference]),
            ],
        );
    }
}
