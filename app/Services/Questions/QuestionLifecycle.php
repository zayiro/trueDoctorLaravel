<?php

namespace App\Services\Questions;

use App\Mail\QuestionAnswered;
use App\Models\Question;
use App\Models\QuestionAnswer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Cierre de los avisos a quien preguntó:
 *  - Al terminar la ventana (48 h por defecto) desde el primer aviso: si hubo más respuestas, UN correo resumen; y se borra su correo.
 *  - Si nadie respondió en N días (30): la pregunta expira y se borra su correo.
 */
class QuestionLifecycle
{
    /** @return array{summaries:int, closed:int, expired:int} */
    public function run(bool $dryRun = false): array
    {
        return array_merge($this->closeWindows($dryRun), $this->expireUnanswered($dryRun));
    }

    /** @return array{summaries:int, closed:int} */
    private function closeWindows(bool $dryRun): array
    {
        $hours = max(1, QuestionSettings::int('questions_notify_window_hours'));
        $out   = ['summaries' => 0, 'closed' => 0];

        Question::query()
            ->whereNotNull('answers_notified_at')
            ->whereNull('window_closed_at')
            ->where('answers_notified_at', '<=', now()->subHours($hours))
            ->orderBy('id')
            ->chunkById(100, function ($rows) use (&$out, $dryRun) {
                foreach ($rows as $q) {
                    $out['closed']++;
                    if ($dryRun) {
                        continue;
                    }

                    $count = $q->answers()->where('status', QuestionAnswer::STATUS_PUBLISHED)->count();
                    if ($count > 1 && $q->email) {
                        try {
                            Mail::to($q->email)->queue(new QuestionAnswered($q, 'summary', $count));
                            $out['summaries']++;
                        } catch (\Throwable $e) {
                            Log::warning('questions.summary_mail_failed', ['question_id' => $q->id, 'error_class' => get_class($e)]);
                        }
                    }

                    // Termina la ventana: ya no hace falta su correo.
                    $q->forceFill(['window_closed_at' => now(), 'email' => null])->save();
                }
            });

        return $out;
    }

    /** @return array{expired:int} */
    private function expireUnanswered(bool $dryRun): array
    {
        $days = max(1, QuestionSettings::int('questions_unanswered_days'));
        $n    = 0;

        Question::query()
            ->where('status', Question::STATUS_APPROVED)
            ->whereNull('first_answer_at')
            ->whereRaw('coalesce(moderated_at, filtered_at, verified_at, created_at) <= ?', [now()->subDays($days)])
            ->orderBy('id')
            ->chunkById(100, function ($rows) use (&$n, $dryRun) {
                foreach ($rows as $q) {
                    $n++;
                    if (! $dryRun) {
                        $q->forceFill(['status' => Question::STATUS_EXPIRED, 'moderated_at' => now(), 'email' => null])->save();
                    }
                }
            });

        return ['expired' => $n];
    }
}
