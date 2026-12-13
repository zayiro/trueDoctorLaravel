<?php

namespace App\Services\Questions;

use App\Mail\QuestionAnswered;
use App\Models\Doctor;
use App\Models\Question;
use App\Models\QuestionAnswer;
use App\Support\QuestionText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Lo que el médico puede hacer con las preguntas: ver su bandeja, responder, editar y borrar su respuesta. Una sola puerta. */
class QuestionAnswering
{
    /** Preguntas aprobadas de las especialidades del médico, con cupo y que él no ha respondido. */
    public static function inboxQuery(Doctor $doctor): Builder
    {
        $max = max(1, QuestionSettings::int('questions_max_answers'));

        return Question::query()
            ->where('status', Question::STATUS_APPROVED)
            ->whereIn('specialty_id', $doctor->specialties()->pluck('specialties.id'))
            ->whereDoesntHave('answers', fn ($a) => $a->where('doctor_id', $doctor->id))
            ->whereRaw('(select count(*) from question_answers qa where qa.question_id = questions.id and qa.status = ?) < ?', [QuestionAnswer::STATUS_PUBLISHED, $max]);
    }

    /** Número para el menú del médico. 0 si la sección está apagada o el médico no es visible. */
    public static function inboxCountFor(?Doctor $doctor): int
    {
        if (! $doctor || ! QuestionSettings::enabled() || ! Doctor::publiclyVisible()->whereKey($doctor->id)->exists()) {
            return 0;
        }

        return self::inboxQuery($doctor)->count();
    }

    public function inbox(Doctor $doctor, int $perPage = 10): LengthAwarePaginator
    {
        return self::inboxQuery($doctor)->with('specialty:id,name')->withCount(['answers as published_answers_count' => fn ($a) => $a->where('status', QuestionAnswer::STATUS_PUBLISHED)])
            ->orderBy('moderated_at')->orderBy('filtered_at')->paginate($perPage)->withQueryString();
    }

    public function mine(Doctor $doctor, int $perPage = 10): LengthAwarePaginator
    {
        return QuestionAnswer::query()->where('doctor_id', $doctor->id)->with('question.specialty:id,name')->orderByDesc('published_at')->paginate($perPage)->withQueryString();
    }

    /** Motivo por el que este médico NO puede responder esta pregunta ahora, o null si puede. */
    public function blockReason(Doctor $doctor, Question $question): ?string
    {
        if (! QuestionSettings::enabled()) {
            return 'La sección de preguntas está apagada por ahora.';
        }
        if (! Doctor::publiclyVisible()->whereKey($doctor->id)->exists()) {
            return 'Tu cuenta aún no está visible al público, por eso no puedes responder preguntas todavía.';
        }
        if ($question->status !== Question::STATUS_APPROVED) {
            return 'Esta pregunta ya no está disponible para responder.';
        }
        if (! $doctor->specialties()->where('specialties.id', $question->specialty_id)->exists()) {
            return 'Esta pregunta es de otra especialidad.';
        }
        if (QuestionAnswer::where('question_id', $question->id)->where('doctor_id', $doctor->id)->exists()) {
            return 'Ya respondiste esta pregunta.';
        }
        if ($question->publishedAnswers()->count() >= max(1, QuestionSettings::int('questions_max_answers'))) {
            return 'Esta pregunta ya tiene el máximo de respuestas.';
        }

        return null;
    }

    /** ¿Puede el médico ver esta pregunta en su panel? (su especialidad y aprobada, o ya la respondió él) */
    public function canView(Doctor $doctor, Question $question): bool
    {
        if (QuestionAnswer::where('question_id', $question->id)->where('doctor_id', $doctor->id)->exists()) {
            return true;
        }

        return $question->status === Question::STATUS_APPROVED
            && $doctor->specialties()->where('specialties.id', $question->specialty_id)->exists();
    }

    /** @return array{ok:bool, message:string, errors?:array<string,string>} */
    public function publish(Doctor $doctor, Question $question, string $body): array
    {
        $check = $this->validated($body);
        if ($check['error'] !== null) {
            return ['ok' => false, 'message' => $check['error']];
        }
        $clean = $check['text'];

        $answer = DB::transaction(function () use ($doctor, $question, $clean) {
            $locked = Question::query()->whereKey($question->id)->lockForUpdate()->first();
            if (! $locked || ($reason = $this->blockReason($doctor, $locked))) {
                return $reason ?? 'Esta pregunta ya no está disponible para responder.';
            }

            $doctor->loadMissing(['user', 'specialties']);
            $a = QuestionAnswer::create([
                'question_id'      => $locked->id,
                'doctor_id'        => $doctor->id,
                'doctor_name'      => mb_substr(QuestionPresenter::displayName($doctor), 0, 120),
                'doctor_specialty' => mb_substr((string) ($doctor->specialties->firstWhere('id', $locked->specialty_id)?->name ?? $doctor->specialties->first()?->name ?? ''), 0, 120) ?: null,
                'body'             => $clean,
                'status'           => QuestionAnswer::STATUS_PUBLISHED,
                'published_at'     => now(),
            ]);

            app(QuestionCatalog::class)->ensureSlug($locked); // su página pública

            if (! $locked->first_answer_at) {
                $locked->forceFill(['first_answer_at' => now()])->save();
            }

            return $a;
        });

        if (is_string($answer)) {
            return ['ok' => false, 'message' => $answer];
        }

        $this->notifyAsker($question->fresh());

        return ['ok' => true, 'message' => 'Tu respuesta se publicó. Quien preguntó recibirá un aviso por correo.'];
    }

    /** @return array{ok:bool, message:string} */
    public function update(QuestionAnswer $answer, Doctor $doctor, string $body): array
    {
        if ((int) $answer->doctor_id !== (int) $doctor->id) {
            return ['ok' => false, 'message' => 'Esa respuesta no es tuya.'];
        }
        $check = $this->validated($body);
        if ($check['error'] !== null) {
            return ['ok' => false, 'message' => $check['error']];
        }
        $clean = $check['text'];

        $answer->forceFill(['body' => $clean, 'edited_at' => now()])->save();

        return ['ok' => true, 'message' => 'Respuesta actualizada.'];
    }

    /** @return array{ok:bool, message:string} */
    public function delete(QuestionAnswer $answer, Doctor $doctor): array
    {
        if ((int) $answer->doctor_id !== (int) $doctor->id) {
            return ['ok' => false, 'message' => 'Esa respuesta no es tuya.'];
        }

        $answer->delete();

        return ['ok' => true, 'message' => 'Respuesta eliminada.'];
    }

    /** @return array{text:string, error:?string} Texto limpio y, si no sirve, el motivo (nunca se mezclan en un mismo valor). */
    private function validated(string $body): array
    {
        $clean = QuestionText::clean($body);
        $min   = QuestionSettings::int('questions_answer_min_chars');
        $max   = QuestionSettings::int('questions_answer_max_chars');
        $error = null;

        if (! QuestionText::hasLetters($clean) || QuestionText::length($clean) < $min) {
            $error = "Escribe una respuesta de al menos {$min} caracteres.";
        } elseif (QuestionText::length($clean) > $max) {
            $error = "La respuesta es muy larga (máximo {$max} caracteres).";
        } elseif (QuestionText::hasContactData($clean)) {
            $error = 'No incluyas correos, enlaces ni teléfonos en la respuesta. Quien pregunte podrá reservar contigo desde tu perfil.';
        }

        return ['text' => $clean, 'error' => $error];
    }

    /** Primera respuesta publicada: aviso inmediato a quien preguntó (las siguientes se resumen al cerrar la ventana). */
    private function notifyAsker(Question $question): void
    {
        if ($question->answers_notified_at || ! $question->email) {
            return;
        }

        try {
            Mail::to($question->email)->queue(new QuestionAnswered($question, 'first', 1));
            $question->forceFill(['answers_notified_at' => now()])->save();
        } catch (\Throwable $e) {
            Log::warning('questions.answer_mail_failed', ['question_id' => $question->id, 'error_class' => get_class($e)]);
        }
    }
}
