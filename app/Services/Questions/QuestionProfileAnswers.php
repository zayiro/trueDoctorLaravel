<?php

namespace App\Services\Questions;

use App\Models\Doctor;
use App\Models\Question;
use App\Models\QuestionAnswer;
use App\Support\DoctorPlan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * «Respuestas recientes» de la ficha pública del médico. Muestra solo respuestas visibles (no ocultas) de preguntas que siguen
 * públicas (aprobadas, con su página), y solo con la sección encendida. Cuántas se muestran lo manda el plan (plans.max_profile_answers).
 */
class QuestionProfileAnswers
{
    /** Respuestas que el plan del médico deja mostrar en su ficha (0 = ninguna). */
    public static function limitFor(Doctor $doctor): int
    {
        $plan = DoctorPlan::for($doctor);

        return $plan ? max(0, (int) ($plan->max_profile_answers ?? 0)) : 0;
    }

    /** @return Collection<int, QuestionAnswer> con la pregunta y su especialidad cargadas. Si algo falla devuelve vacío: la ficha nunca debe romperse. */
    public function latestFor(Doctor $doctor, ?int $limit = null): Collection
    {
        try {
            if (! QuestionSettings::enabled()) {
                return new Collection();
            }
            $limit ??= self::limitFor($doctor);
            if ($limit < 1) {
                return new Collection();
            }

            return QuestionAnswer::query()->published()
                ->where('doctor_id', $doctor->id)
                ->whereHas('question', fn ($q) => $q->where('status', Question::STATUS_APPROVED)->whereNotNull('slug'))
                ->with('question.specialty:id,name,slug')
                ->orderByDesc('published_at')->orderByDesc('id')
                ->limit($limit)->get()
                ->filter(fn (QuestionAnswer $a) => $a->question !== null)->values();
        } catch (\Throwable $e) {
            Log::warning('questions.profile_answers_failed', ['doctor_id' => $doctor->id, 'error' => substr($e->getMessage(), 0, 300)]);

            return new Collection();
        }
    }
}
