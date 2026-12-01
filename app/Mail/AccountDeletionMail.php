<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Correos del flujo de eliminación de cuenta. $kind: requested | admin | executed | closed.
 * Nunca llevan datos médicos ni adjuntos.
 */
class AccountDeletionMail extends Mailable
{
    /** @param array<string, mixed> $data */
    public function __construct(public string $kind, public array $data = [])
    {
    }

    public function envelope(): Envelope
    {
        $subject = match ($this->kind) {
            'requested' => 'Recibimos tu solicitud para eliminar tu cuenta',
            'admin' => 'Nueva solicitud de eliminación de cuenta',
            'executed' => 'Tu cuenta fue eliminada',
            'closed' => 'Sobre tu solicitud de eliminación de cuenta',
            default => 'Tu solicitud de eliminación de cuenta',
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.account.deletion');
    }
}
