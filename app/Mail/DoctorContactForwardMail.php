<?php

namespace App\Mail;

use App\Models\DoctorContactMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Mensaje de un visitante a un médico, ya revisado por el equipo. «Responder» le contesta directo al visitante.
 * A propósito NO va a la cola: se envía al instante, para que el administrador vea de inmediato si salió o falló.
 */
class DoctorContactForwardMail extends Mailable
{
    public function __construct(public DoctorContactMessage $contact)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->contact->client_email, $this->contact->client_name)],
            subject: 'Un paciente te escribió desde tu perfil en OpenDoctor',
        );
    }

    public function content(): Content
    {
        $doctor = $this->contact->doctor;
        $title = $doctor?->gender === 'female' ? 'Dra.' : 'Dr.';

        return new Content(view: 'emails.doctor-contact-forward', with: [
            'doctorName' => trim($title . ' ' . ($doctor?->user?->name ?? '')),
        ]);
    }

    public function attachments(): array
    {
        return [];
    }
}
