<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso a los administradores: ningún proveedor de SMS está enviando. Solo datos simples. */
class SmsOutageMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param string[] $providers */
    public function __construct(
        public array $providers,
        public int $hours,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Los SMS de OpenDoctor no se están enviando');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.sms.outage');
    }
}
