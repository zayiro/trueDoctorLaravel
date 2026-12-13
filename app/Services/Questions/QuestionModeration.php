<?php

namespace App\Services\Questions;

use App\Mail\QuestionRejected;
use App\Models\Question;
use App\Models\QuestionAnswer;
use App\Support\QuestionText;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Decisiones del administrador sobre las preguntas (cola de revisión). Una sola puerta: los controladores solo llaman aquí. */
final class QuestionModeration
{
    public const FILTERS = ['review', 'approved', 'rejected', 'all'];

    public function queue(string $filter, int $perPage = 15): LengthAwarePaginator
    {
        $query = Question::query()->with(['specialty:id,name,slug', 'answers']);

        match ($filter) {
            'approved' => $query->where('status', Question::STATUS_APPROVED)->orderByDesc('moderated_at')->orderByDesc('filtered_at'),
            'rejected' => $query->where('status', Question::STATUS_REJECTED)->orderByDesc('moderated_at')->orderByDesc('filtered_at'),
            'all'      => $query->where('status', '!=', Question::STATUS_UNVERIFIED)->orderByDesc('verified_at'),
            // Las urgentes primero; luego las más antiguas.
            default    => $query->whereIn('status', [Question::STATUS_NEEDS_REVIEW, Question::STATUS_PENDING_REVIEW])
                ->orderByRaw("CASE WHEN urgency = 'Alta' THEN 0 ELSE 1 END")->orderBy('verified_at'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /** @return array{review:int, approved:int, rejected:int, unverified:int} */
    public function counts(): array
    {
        $by = Question::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'review'     => (int) ($by[Question::STATUS_NEEDS_REVIEW] ?? 0) + (int) ($by[Question::STATUS_PENDING_REVIEW] ?? 0),
            'approved'   => (int) ($by[Question::STATUS_APPROVED] ?? 0),
            'rejected'   => (int) ($by[Question::STATUS_REJECTED] ?? 0),
            'unverified' => (int) ($by[Question::STATUS_UNVERIFIED] ?? 0),
        ];
    }

    /**
     * Aprueba (opcionalmente con el texto corregido, p. ej. sin datos personales, y/o con otra especialidad).
     *
     * @return array{ok: bool, message: string}
     */
    public function approve(Question $question, int $adminId, ?string $body = null, ?int $specialtyId = null): array
    {
        if (! in_array($question->status, [Question::STATUS_NEEDS_REVIEW, Question::STATUS_PENDING_REVIEW, Question::STATUS_REJECTED], true)) {
            return ['ok' => false, 'message' => 'Esta pregunta no se puede aprobar en su estado actual.'];
        }

        $data = ['status' => Question::STATUS_APPROVED, 'moderated_by' => $adminId, 'moderated_at' => now(), 'reject_reason' => null];

        if ($body !== null) {
            $clean = QuestionText::clean($body);
            if (QuestionText::length($clean) < QuestionSettings::int('questions_min_chars') || ! QuestionText::hasLetters($clean)) {
                return ['ok' => false, 'message' => 'El texto corregido es muy corto o no tiene palabras.'];
            }
            $data['body'] = mb_substr($clean, 0, QuestionSettings::int('questions_max_chars'));
        }
        if ($specialtyId !== null && $specialtyId !== (int) $question->specialty_id) {
            if (! in_array($specialtyId, array_column(QuestionIntake::specialtyOptions(), 'id'), true)) {
                return ['ok' => false, 'message' => 'Esa especialidad no tiene médicos visibles para responder.'];
            }
            $data['specialty_id'] = $specialtyId;
        }

        $question->forceFill($data)->save();
        $sent = app(QuestionDoctorNotifier::class)->notifyApproved($question->fresh());

        return ['ok' => true, 'message' => 'Pregunta aprobada: queda lista para que un médico la responda.' . ($sent > 0 ? " Avisamos a {$sent} " . ($sent === 1 ? 'médico.' : 'médicos.') : '')];
    }

    /** @return array{ok: bool, message: string} */
    public function reject(Question $question, int $adminId, string $reason): array
    {
        if (! in_array($question->status, [Question::STATUS_NEEDS_REVIEW, Question::STATUS_PENDING_REVIEW, Question::STATUS_APPROVED], true)) {
            return ['ok' => false, 'message' => 'Esta pregunta no se puede rechazar en su estado actual.'];
        }

        $reason = trim(mb_substr($reason, 0, 500));
        $question->forceFill(['status' => Question::STATUS_REJECTED, 'moderated_by' => $adminId, 'moderated_at' => now(), 'reject_reason' => $reason])->save();

        $sent = $this->notify($question, $reason);

        return ['ok' => true, 'message' => $sent ? 'Pregunta rechazada. Quien la escribió recibió un correo con el motivo.' : 'Pregunta rechazada. No pudimos enviar el correo.'];
    }

    /** Devuelve a la cola una pregunta rechazada (por ejemplo, un falso positivo de la IA). */
    public function reopen(Question $question, int $adminId): array
    {
        if ($question->status !== Question::STATUS_REJECTED) {
            return ['ok' => false, 'message' => 'Esa pregunta no estaba rechazada.'];
        }

        $question->forceFill(['status' => Question::STATUS_NEEDS_REVIEW, 'moderated_by' => $adminId, 'moderated_at' => now(), 'reject_reason' => null])->save();

        return ['ok' => true, 'message' => 'La pregunta volvió a la cola de revisión.'];
    }

    /**
     * Cambia la especialidad de una pregunta YA aprobada (la eligieron mal). Las respuestas ya publicadas no se tocan;
     * los médicos de la especialidad nueva reciben el aviso de la campana como si fuera una pregunta recién aprobada.
     */
    public function reassign(Question $question, int $adminId, int $specialtyId): array
    {
        if ($question->status !== Question::STATUS_APPROVED) {
            return ['ok' => false, 'message' => 'Solo se puede reasignar una pregunta aprobada.'];
        }
        if ($specialtyId === (int) $question->specialty_id) {
            return ['ok' => false, 'message' => 'Esa ya es la especialidad de la pregunta.'];
        }
        if (! in_array($specialtyId, array_column(QuestionIntake::specialtyOptions(), 'id'), true)) {
            return ['ok' => false, 'message' => 'Esa especialidad no tiene médicos visibles para responder.'];
        }

        $question->forceFill(['specialty_id' => $specialtyId, 'moderated_by' => $adminId, 'moderated_at' => now(), 'doctors_notified_at' => null])->save();
        $sent = app(QuestionDoctorNotifier::class)->notifyApproved($question->fresh());

        return ['ok' => true, 'message' => 'Pregunta reasignada.' . ($sent > 0 ? " Avisamos a {$sent} " . ($sent === 1 ? 'médico' : 'médicos') . ' de la nueva especialidad.' : '')];
    }

    /** Oculta una respuesta publicada: deja de mostrarse a todos. */
    public function hideAnswer(QuestionAnswer $answer, int $adminId): array
    {
        if ($answer->status !== QuestionAnswer::STATUS_PUBLISHED) {
            return ['ok' => false, 'message' => 'Esa respuesta ya estaba oculta.'];
        }

        $answer->forceFill(['status' => QuestionAnswer::STATUS_HIDDEN, 'hidden_by' => $adminId, 'hidden_at' => now()])->save();

        return ['ok' => true, 'message' => 'Respuesta oculta: ya no se muestra a nadie.'];
    }

    public function unhideAnswer(QuestionAnswer $answer, int $adminId): array
    {
        if ($answer->status !== QuestionAnswer::STATUS_HIDDEN) {
            return ['ok' => false, 'message' => 'Esa respuesta no estaba oculta.'];
        }

        $answer->forceFill(['status' => QuestionAnswer::STATUS_PUBLISHED, 'hidden_by' => null, 'hidden_at' => null])->save();

        return ['ok' => true, 'message' => 'La respuesta volvió a mostrarse.'];
    }

    private function notify(Question $question, string $reason): bool
    {
        try {
            Mail::to($question->email)->queue(new QuestionRejected($question, $reason !== '' ? $reason : 'No cumple las normas de esta sección.'));

            return true;
        } catch (\Throwable $e) {
            Log::warning('questions.rejected_mail_failed', ['question_id' => $question->id, 'error_class' => get_class($e)]);

            return false;
        }
    }
}
