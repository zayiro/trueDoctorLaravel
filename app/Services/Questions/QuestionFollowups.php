<?php

namespace App\Services\Questions;

use App\Mail\QuestionFollowupMail;
use App\Models\Question;
use App\Models\QuestionFollowup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * Correos de seguimiento para quien marcó la casilla OPCIONAL al preguntar. Una sola fuente de las reglas:
 *  - solo se envía con la sección y el interruptor de seguimiento encendidos;
 *  - los días salen del ajuste questions_followup_days (contados desde la autorización);
 *  - un paso que ya pasó hace más de STALE_DAYS no se envía tarde: se salta;
 *  - se corta solo si la persona se dio de baja, si su pregunta fue rechazada o si ya reservó una cita después de autorizar.
 * `sent_count` cuenta los PASOS ya resueltos (enviados o saltados). Nunca menciona el tema de la pregunta (así lo dicen los términos).
 */
class QuestionFollowups
{
    /** Un paso que lleva más de estos días vencido no se manda (evita avisos tardíos si se enciende el interruptor mucho después). */
    public const STALE_DAYS = 7;

    public static function sendingEnabled(): bool
    {
        return QuestionSettings::enabled() && QuestionSettings::int('questions_followup_enabled') === 1;
    }

    public static function unsubscribeUrl(int $followupId): string
    {
        return URL::signedRoute('questions.followup.unsubscribe', ['followup' => $followupId]);
    }

    /** La persona se da de baja: se borra su correo (queda solo la huella para no escribirle) y no se le vuelve a escribir. */
    public function unsubscribe(int $followupId): bool
    {
        $f = QuestionFollowup::find($followupId);
        if (! $f) {
            return false;
        }
        if ($f->unsubscribed_at === null || $f->email !== '') {
            $f->forceFill(['unsubscribed_at' => $f->unsubscribed_at ?? now(), 'email' => ''])->save();
        }

        return true;
    }

    /** ¿Ya reservó una cita (con ese correo) después de dar su autorización? */
    public function hasBookedSince(string $email, $since): bool
    {
        $email = mb_strtolower(trim($email));
        if ($email === '') {
            return false;
        }

        return DB::table('appointments as a')
            ->join('patients as p', 'p.id', '=', 'a.patient_id')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->whereRaw('LOWER(u.email) = ?', [$email])
            ->where('a.created_at', '>=', $since)
            ->whereNull('a.deleted_at')
            ->exists();
    }

    /** @return array{sent:int,skipped:int,finished:int,purged:int} (con $dryRun, «sent» = los que se enviarían) */
    public function run(bool $dryRun = false): array
    {
        $out = ['sent' => 0, 'skipped' => 0, 'finished' => 0, 'purged' => 0];
        $out['purged'] = $this->purge($dryRun);

        $days = QuestionSettings::followupDays();
        if (! self::sendingEnabled() || ! $days) {
            return $out;
        }
        $total = count($days);

        QuestionFollowup::query()
            ->whereNull('unsubscribed_at')->where('sent_count', '<', $total)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use (&$out, $days, $total, $dryRun) {
                foreach ($rows as $f) {
                    $this->process($f, $days, $total, $dryRun, $out);
                }
            });

        return $out;
    }

    private function process(QuestionFollowup $f, array $days, int $total, bool $dryRun, array &$out): void
    {
        try {
            $email = (string) $f->email;
            $q     = $f->question_id ? Question::find($f->question_id) : null;

            // Cortes: sin correo, pregunta rechazada o ya reservó una cita. Se cierra la secuencia sin escribirle.
            if ($email === '' || ($q && $q->status === Question::STATUS_REJECTED) || $this->hasBookedSince($email, $f->consent_at)) {
                if (! $dryRun) {
                    $f->forceFill(['sent_count' => $total])->save();
                }
                $out['finished']++;

                return;
            }

            $step = (int) $f->sent_count;
            // Pasos cuya ventana ya pasó: se saltan.
            while ($step < $total && $f->consent_at->copy()->addDays($days[$step] + self::STALE_DAYS)->isPast()) {
                $step++;
                $out['skipped']++;
            }
            if ($step >= $total) {
                if (! $dryRun) {
                    $f->forceFill(['sent_count' => $total])->save();
                }
                $out['finished']++;

                return;
            }
            if ($f->consent_at->copy()->addDays($days[$step])->isFuture()) {
                if (! $dryRun && $step !== (int) $f->sent_count) {
                    $f->forceFill(['sent_count' => $step])->save();
                }

                return; // todavía no toca
            }

            $out['sent']++;
            if ($dryRun) {
                return;
            }
            Mail::to($email)->queue(new QuestionFollowupMail((int) $f->id, $step + 1, $total));
            $f->forceFill(['sent_count' => $step + 1, 'last_sent_at' => now()])->save();
        } catch (\Throwable $e) {
            Log::warning('questions.followup_failed', ['followup_id' => $f->id, 'error_class' => get_class($e)]);
        }
    }

    /** Borra el registro de quien ya terminó la secuencia o se dio de baja, pasados los días de retención. @return int */
    public function purge(bool $dryRun = false): int
    {
        $total = max(1, count(QuestionSettings::followupDays()));
        $query = QuestionFollowup::query()
            ->where('updated_at', '<=', now()->subDays(max(1, QuestionSettings::int('questions_followup_keep_days'))))
            ->where(fn ($q) => $q->whereNotNull('unsubscribed_at')->orWhere('sent_count', '>=', $total));

        return $dryRun ? $query->count() : (int) $query->delete();
    }
}
