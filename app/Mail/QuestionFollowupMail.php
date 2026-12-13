<?php

namespace App\Mail;

use App\Models\QuestionFollowup;
use App\Services\Questions\QuestionFollowups;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/** Correo de seguimiento (paso $step de $total). Genérico: no menciona el tema de la pregunta. Lleva el enlace para darse de baja. */
class QuestionFollowupMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public int $followupId, public int $step = 1, public int $total = 1)
    {
    }

    private function unsubscribe(): string
    {
        return QuestionFollowups::unsubscribeUrl($this->followupId);
    }

    public function envelope(): Envelope
    {
        // REVISAR CON ABOGADO: asuntos de comunicaciones de seguimiento.
        return new Envelope(subject: match (true) {
            $this->step >= $this->total && $this->total > 1 => 'Último aviso de OpenDoctor: tu salud, a un clic',
            $this->step === 1                              => '¿Pudiste resolver tu duda? OpenDoctor',
            default                                        => 'Un médico puede ayudarte, en OpenDoctor',
        });
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<' . $this->unsubscribe() . '>']);
    }

    public function content(): Content
    {
        $f = QuestionFollowup::find($this->followupId);

        return new Content(
            view: 'emails.question-followup',
            with: [
                'step'        => $this->step,
                'total'       => $this->total,
                'last'        => $this->step >= $this->total,
                'searchUrl'   => url('/search'),
                'answeredUrl' => route('questions.answered'),
                'unsubscribe' => $this->unsubscribe(),
                'since'       => $f?->consent_at?->locale('es')->translatedFormat('j \d\e F \d\e Y'),
            ],
        );
    }
}
