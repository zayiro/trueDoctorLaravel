<?php

namespace App\Services\Plans;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Support\Tz;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Único lugar que sabe del tope mensual de minutos del escriba con IA.
 *
 *  - El tope vive en el plan (plans.ai_scribe_monthly_minutes; 0 = sin tope) y se edita desde el panel de planes.
 *  - El cupo es de la CUENTA que paga el escriba, la misma que decide AiScribeAccess::grantFor():
 *    el médico con plan propio gasta el suyo; un médico en una cita de clínica gasta el cupo de la clínica (compartido por todos sus especialistas).
 *  - El mes es el mes calendario en la zona del negocio (Tz::business(), Bogotá): del día 1 a las 00:00 al último instante del mes.
 *  - Solo cuentan los usos con estado «ok» (audio_seconds de ai_scribe_runs): si el procesamiento falla y el médico no recibe nota, no gasta tope.
 *  - El tope impide EMPEZAR otra grabación; una consulta que ya empezó puede terminar y subirse aunque se pase del tope.
 */
final class AiScribeQuota
{
    public const COUNTED_STATUS = 'ok';

    /** Primer instante del mes de $now, en la zona del negocio. */
    public function monthStart(?\DateTimeInterface $now = null): Carbon
    {
        $base = $now ? Carbon::instance($now) : Carbon::now();

        return $base->setTimezone(Tz::business())->startOfMonth();
    }

    /** Primer instante del mes siguiente (cuando se renueva el cupo). */
    public function nextReset(?\DateTimeInterface $now = null): Carbon
    {
        return $this->monthStart($now)->addMonthNoOverflow()->startOfMonth();
    }

    /** Minutos al mes que da el plan (0 = sin tope). Nunca lanza: sin la columna, sin tope. */
    public function limitMinutes(int $planId): int
    {
        try {
            return max(0, (int) DB::table('plans')->where('id', $planId)->value('ai_scribe_monthly_minutes'));
        } catch (\Throwable) {
            return 0;
        }
    }

    /** Segundos de audio ya gastados este mes por la cuenta ('doctor' o 'clinic'). */
    public function usedSeconds(string $accountType, int $accountId, ?\DateTimeInterface $now = null): int
    {
        $from = $this->monthStart($now)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');

        return (int) DB::table('ai_scribe_runs')
            ->where('account_type', $accountType)->where('account_id', $accountId)
            ->where('status', self::COUNTED_STATUS)->where('created_at', '>=', $from)
            ->sum('audio_seconds');
    }

    /**
     * Estado del cupo de una cuenta, o null si su plan no lo limita.
     *
     * @param  array{plan_id:int, account_type:string, account_id:int}  $grant  lo que devuelve AiScribeAccess::grantFor()
     * @return array{limit_minutes:int, used_minutes:float, remaining_minutes:int, exhausted:bool, account_type:string, resets_at:Carbon, resets_text:string}|null
     */
    public function status(array $grant, ?\DateTimeInterface $now = null): ?array
    {
        $limit = $this->limitMinutes((int) $grant['plan_id']);
        if ($limit <= 0) {
            return null;
        }

        $used = $this->usedSeconds((string) $grant['account_type'], (int) $grant['account_id'], $now);
        $reset = $this->nextReset($now);

        return [
            'limit_minutes'     => $limit,
            'used_minutes'      => round($used / 60, 1),
            'remaining_minutes' => max(0, (int) floor(($limit * 60 - $used) / 60)),
            'exhausted'         => $used >= $limit * 60,
            'account_type'      => (string) $grant['account_type'],
            'resets_at'         => $reset,
            'resets_text'       => $reset->format('d/m/Y'),
        ];
    }

    public function exhausted(array $grant, ?\DateTimeInterface $now = null): bool
    {
        return (bool) ($this->status($grant, $now)['exhausted'] ?? false);
    }

    /** Estado del cupo para una cita (lo que el panel muestra). null si no hay quien lo dé o no hay tope. */
    public function forAppointment(Doctor $doctor, Appointment $appointment): ?array
    {
        $grant = app(AiScribeAccess::class)->grantFor($doctor, $appointment);

        return $grant ? $this->status($grant) : null;
    }
}
