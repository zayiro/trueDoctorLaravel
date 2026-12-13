<?php

namespace App\Mail;

use App\Models\Question;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso a quien preguntó: 'first' = ya tiene una respuesta; 'summary' = al cerrar la ventana, el total de respuestas. Sin texto de salud. */
class QuestionAnswered extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Question $question, public string $kind = 'first', public int $count = 1)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->kind === 'summary'
            ? "Tu pregunta en OpenDoctor ya tiene {$this->count} respuestas"
            : 'Un médico respondió tu pregunta en OpenDoctor');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.question-answered',
            with: [
                'kind'  => $this->kind,
                'count' => $this->count,
                'url'   => $this->question->accessUrl(),
            ],
        );
    }
}
