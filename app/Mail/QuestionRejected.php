<?php

namespace App\Mail;

use App\Models\Question;
use App\Services\Questions\QuestionSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso a quien preguntó de que su pregunta no se publicó. No repite lo que escribió (nada de salud en el correo). */
class QuestionRejected extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Question $question, public string $reason)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sobre tu pregunta en OpenDoctor');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.question-rejected',
            with: [
                'reason'    => $this->reason,
                'emergency' => QuestionSettings::emergencyLines(),
                'url'       => route('questions.index'),
            ],
        );
    }
}
