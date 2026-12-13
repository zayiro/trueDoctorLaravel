<?php

namespace App\Mail;

use App\Models\Question;
use App\Services\Questions\QuestionSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Correo para confirmar la pregunta. No lleva el texto de la pregunta (nada de salud en el correo). */
class QuestionVerification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Question $question, public string $token)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirma tu pregunta en OpenDoctor');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.question-verification',
            with: [
                'specialty' => (string) ($this->question->specialty?->name ?? 'medicina'),
                'hours'     => max(1, QuestionSettings::int('questions_unverified_hours')),
                'url'       => route('questions.status', ['token' => $this->token]),
            ],
        );
    }
}
