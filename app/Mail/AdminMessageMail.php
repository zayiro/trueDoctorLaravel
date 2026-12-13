<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Aviso operativo del equipo de OpenDoctor a una persona (no es un correo promocional). */
class AdminMessageMail extends Mailable
{
    public function __construct(public string $subjectLine, public string $bodyText, public string $userName)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-message');
    }
}
