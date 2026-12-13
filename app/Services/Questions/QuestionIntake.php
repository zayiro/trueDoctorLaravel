<?php

namespace App\Services\Questions;

use App\Jobs\ScreenQuestion;
use App\Mail\QuestionVerification;
use App\Models\Question;
use App\Models\QuestionFollowup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Recibir una pregunta, verificar el correo y reenviar el enlace. No decide nada médico: eso es de QuestionScreening y de la cola del administrador. */
class QuestionIntake
{
    public const REASON_EMAIL_LIMIT = 'email_limit';
    public const REASON_IP_LIMIT    = 'ip_limit';
    public const REASON_MAIL_FAILED = 'mail_failed';
    public const REASON_TOO_SOON    = 'too_soon';
    public const REASON_MAX_RESENDS = 'max_resends';
    public const REASON_NOT_PENDING = 'not_pending';

    /** Especialidades con al menos un médico visible: solo a esas se puede preguntar (si no, nadie respondería). @return list<array{id:int,name:string}> */
    public static function specialtyOptions(): array
    {
        return DB::table('specialties as s')
            ->where('s.status', 1)
            ->whereExists(fn ($q) => $q->select(DB::raw(1))
                ->from('doctor_specialty as ds')
                ->join('doctors as d', 'd.id', '=', 'ds.doctor_id')
                ->whereColumn('ds.specialty_id', 's.id')
                ->where('d.active', 1)
                ->where('d.validation_status', 'approved'))
            ->orderBy('s.name')
            ->get(['s.id', 's.name'])
            ->map(fn ($r) => ['id' => (int) $r->id, 'name' => (string) $r->name])
            ->all();
    }

    /**
     * @param array{body:string,specialty_id:int,email:string,followup:bool} $in datos ya validados y limpios
     * @return array{ok:bool,reason:?string,question:?Question,token:?string}
     */
    public function submit(array $in, ?string $ip): array
    {
        $emailHash = Question::fingerprint($in['email']);
        $ipHash    = $ip ? Question::fingerprint($ip) : null;

        if (Question::where('email_hash', $emailHash)->where('created_at', '>=', now()->subDay())->count() >= QuestionSettings::int('questions_email_per_day')) {
            return $this->no(self::REASON_EMAIL_LIMIT);
        }
        if ($ipHash && Question::where('ip_hash', $ipHash)->where('created_at', '>=', now()->subHour())->count() >= QuestionSettings::int('questions_ip_per_hour')) {
            return $this->no(self::REASON_IP_LIMIT);
        }

        $token = Question::newToken();
        $now   = now();

        $question = Question::create([
            'token_hash'          => Question::hashToken($token),
            'access_token'        => $token,
            'specialty_id'        => $in['specialty_id'],
            'body'                => $in['body'],
            'email'               => $in['email'],
            'email_hash'          => $emailHash,
            'ip_hash'             => $ipHash,
            'status'              => Question::STATUS_UNVERIFIED,
            'consent_terms_at'    => $now,
            'consent_health_at'   => $now,
            'followup_consent_at' => ! empty($in['followup']) ? $now : null,
            'consent_version'     => (string) config('questions.terms_version'),
            'expires_at'          => $now->copy()->addHours(max(1, QuestionSettings::int('questions_unverified_hours'))),
            'verification_sent_at' => $now,
        ]);

        if (! $this->sendVerification($question, $token)) {
            $question->delete();

            return $this->no(self::REASON_MAIL_FAILED);
        }

        return ['ok' => true, 'reason' => null, 'question' => $question, 'token' => $token];
    }

    /** Confirma el correo (idempotente). Falso si el plazo ya venció. */
    public function confirm(Question $question): bool
    {
        if (! $question->isUnverified()) {
            return true;
        }
        if ($question->isExpired()) {
            return false;
        }

        DB::transaction(function () use ($question) {
            $question->update([
                'status'      => Question::STATUS_PENDING_REVIEW,
                'verified_at' => now(),
                'expires_at'  => null,
            ]);

            // La autorización de seguimiento solo vale cuando el correo ya está confirmado.
            if ($question->followup_consent_at) {
                $existing = QuestionFollowup::where('email_hash', $question->email_hash)->first();
                $data = [
                    'question_id'     => $question->id,
                    'email'           => $question->email,
                    'specialty_id'    => $question->specialty_id,
                    'consent_at'      => $question->followup_consent_at,
                    'consent_version' => $question->consent_version,
                    'unsubscribed_at' => null,
                ];
                if ($existing) {
                    $existing->update($data);
                } else {
                    QuestionFollowup::create($data + [
                        'email_hash'       => $question->email_hash,
                        'unsubscribe_hash' => hash('sha256', Str::random(48)),
                    ]);
                }
            }
        });

        // El filtro automático corre en segundo plano, cuando la confirmación ya quedó guardada.
        ScreenQuestion::dispatch($question->id)->afterCommit();

        return true;
    }

    /** Reenvía el correo con un enlace NUEVO (el anterior deja de servir). @return array{ok:bool,reason:?string,token:?string} */
    public function resend(Question $question): array
    {
        if (! $question->isUnverified() || $question->isExpired()) {
            return ['ok' => false, 'reason' => self::REASON_NOT_PENDING, 'token' => null];
        }
        if ($question->resend_count >= QuestionSettings::int('questions_resend_max')) {
            return ['ok' => false, 'reason' => self::REASON_MAX_RESENDS, 'token' => null];
        }
        $wait = QuestionSettings::int('questions_resend_minutes');
        if ($question->verification_sent_at && $question->verification_sent_at->gt(now()->subMinutes($wait))) {
            return ['ok' => false, 'reason' => self::REASON_TOO_SOON, 'token' => null];
        }

        $token = Question::newToken();
        $question->update([
            'token_hash'           => Question::hashToken($token),
            'access_token'         => $token,
            'verification_sent_at' => now(),
            'resend_count'         => $question->resend_count + 1,
        ]);

        if (! $this->sendVerification($question, $token)) {
            return ['ok' => false, 'reason' => self::REASON_MAIL_FAILED, 'token' => null];
        }

        return ['ok' => true, 'reason' => null, 'token' => $token];
    }

    private function sendVerification(Question $question, string $token): bool
    {
        try {
            Mail::to($question->email)->queue(new QuestionVerification($question, $token));

            return true;
        } catch (\Throwable $e) {
            Log::warning('questions.verification_mail_failed', ['question_id' => $question->id, 'error_class' => get_class($e)]);

            return false;
        }
    }

    private function no(string $reason): array
    {
        return ['ok' => false, 'reason' => $reason, 'question' => null, 'token' => null];
    }
}
