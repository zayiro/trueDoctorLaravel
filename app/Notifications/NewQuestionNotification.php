<?php

namespace App\Notifications;

use App\Models\Question;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Campana para el médico: hay una pregunta nueva de su especialidad. No lleva el texto de la pregunta. */
class NewQuestionNotification extends Notification
{
    use Queueable;

    public function __construct(protected Question $question)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $specialty = (string) ($this->question->specialty?->name ?? 'tu especialidad');

        return [
            'question_id' => $this->question->id,
            'title'       => 'Nueva pregunta de un paciente',
            'message'     => "Un paciente hizo una pregunta para {$specialty}. Puedes responderla desde «Preguntas de pacientes».",
            'action_url'  => route('partner.questions.show', ['question' => $this->question->id], false),
        ];
    }
}
