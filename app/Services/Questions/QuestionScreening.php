<?php

namespace App\Services\Questions;

use App\Mail\QuestionRejected;
use App\Models\Question;
use App\Models\Specialty;
use App\Services\AI\AiJsonClient;
use App\Services\AiModels\AiModelResolver;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Filtro automático de una pregunta recién confirmada: la IA clasifica (QuestionTriageRules) y se guarda el resultado.
 * Si la IA falla, la pregunta NO se pierde ni se publica: pasa a la cola del administrador. Nunca registra el texto de la pregunta.
 */
class QuestionScreening
{
    public function __construct(private readonly AiJsonClient $ai)
    {
    }

    public function screen(Question $question): void
    {
        if ($question->status !== Question::STATUS_PENDING_REVIEW) {
            return; // ya se revisó (o aún no confirmó el correo)
        }

        $question->loadMissing('specialty');
        [$ai, $model] = $this->classify($question);

        $decision = QuestionTriageRules::decide(
            $ai,
            (string) $question->body,
            (string) ($question->specialty?->slug ?? ''),
            QuestionSettings::autoMode(),
            QuestionSettings::reviewSensitive(),
        );

        $question->forceFill([
            'status'      => $decision['status'],
            'urgency'     => $decision['urgency'],
            'ai_verdict'  => $decision['verdict'],
            'ai_reasons'  => array_merge($decision['reasons'], $ai && $ai['motivo'] !== '' ? ['note:' . $ai['motivo']] : []),
            'ai_model'    => $model,
            'filtered_at' => now(),
        ])->save();

        if ($decision['status'] === Question::STATUS_APPROVED) {
            app(QuestionDoctorNotifier::class)->notifyApproved($question->fresh());
        }

        if ($decision['status'] === Question::STATUS_REJECTED) {
            $this->notifyRejected($question, QuestionTriageRules::rejectionText($decision['reasons']));
        }
    }

    /** @return array{0: ?array, 1: ?string} [clasificación normalizada o null, modelo que respondió] */
    private function classify(Question $question): array
    {
        $names = Specialty::query()->where('status', 1)->orderBy('name')->get(['name', 'slug'])
            ->map(fn ($s) => "{$s->name} = {$s->slug}")->implode('; ');

        $system = QuestionTriageRules::systemPrompt($names, QuestionSettings::promptTexts());
        $user   = QuestionTriageRules::userMessage((string) $question->body);

        $models = array_values(array_unique(array_filter([QuestionSettings::aiModel(), QuestionSettings::aiFallbackModel()])));
        $tried  = [];

        foreach ($models as $model) {
            $provider = AiModelResolver::providerFor($model);
            if (isset($tried[$provider])) {
                continue; // el respaldo debe ser de OTRO proveedor para servir de algo
            }
            $tried[$provider] = true;

            try {
                $out = $this->ai->complete($provider, $model, $system, $user, QuestionTriageRules::schema(), 'clasificar_pregunta', 30);

                return [QuestionTriageRules::normalize((array) $out['data']), $model];
            } catch (\Throwable $e) {
                Log::warning('questions.screening.ai_failed', ['question_id' => $question->id, 'model' => $model, 'error_class' => get_class($e), 'error' => mb_substr($e->getMessage(), 0, 120)]);
            }
        }

        return [null, null];
    }

    private function notifyRejected(Question $question, string $reason): void
    {
        try {
            Mail::to($question->email)->queue(new QuestionRejected($question, $reason));
        } catch (\Throwable $e) {
            Log::warning('questions.rejected_mail_failed', ['question_id' => $question->id, 'error_class' => get_class($e)]);
        }
    }
}
