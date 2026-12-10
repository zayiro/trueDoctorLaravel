<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso al usuario de que OpenDoctor retiró el plan que le había regalado. Solo datos simples. */
class PlanCourtesyEndedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $userName,
        public string $planName,
        public ?string $keptUntil,
        public ?string $freeName,
        public int $addressesOff,
        public int $doctorsOff,
        public string $accountUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Terminó tu {$this->planName} de cortesía");
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.plans.courtesy-ended');
    }
}
