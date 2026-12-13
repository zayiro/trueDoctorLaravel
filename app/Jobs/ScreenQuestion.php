<?php

namespace App\Jobs;

use App\Models\Question;
use App\Services\Questions\QuestionScreening;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Corre el filtro automático de una pregunta ya confirmada. Se manda el id (no el texto) a la cola. */
class ScreenQuestion implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $questionId)
    {
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(QuestionScreening $screening): void
    {
        $question = Question::find($this->questionId);

        if ($question) {
            $screening->screen($question);
        }
    }

    /** Si todo falla, la pregunta no se pierde: pasa a la cola del administrador. */
    public function failed(\Throwable $e): void
    {
        Question::where('id', $this->questionId)
            ->where('status', Question::STATUS_PENDING_REVIEW)
            ->update(['status' => Question::STATUS_NEEDS_REVIEW, 'ai_reasons' => json_encode(['ai_unavailable']), 'filtered_at' => now()]);
    }
}
