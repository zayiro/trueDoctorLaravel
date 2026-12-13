<?php

namespace App\Services\Questions;

use App\Models\Question;
use App\Models\QuestionAnswer;
use Illuminate\Support\Facades\DB;

/** Borra las preguntas cuyo correo no se confirmó a tiempo (nadie las vio) y las rechazadas que ya cumplieron su plazo. */
class QuestionRetention
{
    /** @return int preguntas borradas (o que se borrarían con $dryRun) */
    public function purgeUnverified(bool $dryRun = false): int
    {
        $total = 0;

        Question::where('status', Question::STATUS_UNVERIFIED)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(200, function ($rows) use (&$total, $dryRun) {
                foreach ($rows as $question) {
                    if (! $dryRun) {
                        $question->delete();
                    }
                    $total++;
                }
            });

        return $total;
    }

    /** Borra las preguntas rechazadas pasado el plazo (con su correo cifrado). @return int borradas (o que se borrarían con $dryRun) */
    public function purgeRejected(bool $dryRun = false): int
    {
        $days  = max(1, QuestionSettings::int('questions_rejected_retention_days'));
        $total = 0;

        Question::whereIn('status', [Question::STATUS_REJECTED, Question::STATUS_EXPIRED])
            ->where(fn ($q) => $q->where('moderated_at', '<=', now()->subDays($days))
                ->orWhere(fn ($w) => $w->whereNull('moderated_at')->where('filtered_at', '<=', now()->subDays($days))))
            ->orderBy('id')
            ->chunkById(200, function ($rows) use (&$total, $dryRun) {
                foreach ($rows as $question) {
                    if (! $dryRun) {
                        $question->delete();
                    }
                    $total++;
                }
            });

        return $total;
    }

    /**
     * Respuestas de médicos que borraron su cuenta: se retira su nombre («Un especialista de OpenDoctor») y el vínculo.
     * Una respuesta de un médico que solo se retiró (su cuenta sigue existiendo) NO se toca.
     *
     * @return int respuestas anonimizadas (o que se anonimizarían con $dryRun)
     */
    public function scrubErasedDoctors(bool $dryRun = false): int
    {
        $query = QuestionAnswer::query()->whereNotNull('doctor_id')->whereNotExists(function ($q) {
            $q->select(DB::raw(1))->from('doctors as d')->join('users as u', 'u.id', '=', 'd.user_id')->whereColumn('d.id', 'question_answers.doctor_id');
        });

        if ($dryRun) {
            return $query->count();
        }

        return $query->update(['doctor_id' => null, 'doctor_name' => QuestionAnswer::ANONYMOUS_NAME, 'updated_at' => now()]);
    }
}
