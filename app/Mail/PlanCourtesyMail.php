<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso al usuario de que OpenDoctor le activó un plan de pago sin costo. Solo datos simples. */
class PlanCourtesyMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $userName,
        public string $planName,
        public string $endsAt,
        public string $profileUrl,
        public string $period = '12 meses',
        public int $renewDays = 30,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Activamos tu {$this->planName} en OpenDoctor");
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.plans.courtesy');
    }
}
