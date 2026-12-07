<?php

namespace App\Services\AI;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\Payments\AppointmentCheckout;
use App\Services\Plans\AiScribeAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Único lugar que anota cuánto cuesta cada uso del escriba (ai_scribe_runs) y que calcula ese costo con las tarifas de ai_rates.
 * Guarda medidas (segundos, tokens) y costo estimado; nunca el contenido de la consulta.
 * record() jamás lanza: un fallo al anotar no puede romper la nota del médico.
 */
final class ScribeUsageLog
{
    /**
     * @param array{
     *   job_token?:string, doctor_id?:int, appointment_id?:?int, mode?:string, language?:string, status:string,
     *   transcription?:array, structuring?:array
     * } $d
     */
    public static function record(array $d): void
    {
        try {
            $tr = (array) ($d['transcription'] ?? []);
            $st = (array) ($d['structuring'] ?? []);

            $doctor = ! empty($d['doctor_id']) ? Doctor::with('settings.plan')->find((int) $d['doctor_id']) : null;
            $appointment = ! empty($d['appointment_id']) ? Appointment::with(['service', 'address'])->find((int) $d['appointment_id']) : null;
            $grant = ($doctor && $appointment) ? app(AiScribeAccess::class)->grantFor($doctor, $appointment) : null;

            $seconds = (int) round((float) ($tr['audio_seconds'] ?? 0));
            $diarized = (bool) ($tr['diarized'] ?? false);
            $in = (int) ($st['input_tokens'] ?? 0);
            $out = (int) ($st['output_tokens'] ?? 0);

            $costTr = self::transcriptionCost((string) ($tr['provider'] ?? ''), (string) ($tr['model'] ?? ''), $seconds, $diarized);
            $costSt = self::structuringCost((string) ($st['provider'] ?? ''), (string) ($st['model'] ?? ''), $in, $out);

            DB::table('ai_scribe_runs')->insert([
                'appointment_id' => $appointment?->id,
                'doctor_id' => $doctor?->id,
                'plan_id' => $grant['plan_id'] ?? null,
                'account_type' => $grant['account_type'] ?? null,
                'account_id' => $grant['account_id'] ?? null,
                'modality' => $appointment ? ($appointment->isVirtual() ? 'virtual' : 'presential') : null,
                'paid_online' => $appointment ? AppointmentCheckout::isPaidOnline($appointment) : null,
                'mode' => $d['mode'] ?? null,
                'language' => $d['language'] ?? null,
                'status' => (string) $d['status'],
                'audio_seconds' => $seconds,
                'diarized' => $diarized,
                'transcription_provider' => ($tr['provider'] ?? null) ?: null,
                'transcription_model' => ($tr['model'] ?? null) ?: null,
                'input_tokens' => $in,
                'output_tokens' => $out,
                'structuring_provider' => ($st['provider'] ?? null) ?: null,
                'structuring_model' => ($st['model'] ?? null) ?: null,
                'cost_transcription_usd' => $costTr,
                'cost_structuring_usd' => $costSt,
                'cost_total_usd' => round($costTr + $costSt, 6),
                'job_token' => $d['job_token'] ?? null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('ScribeUsageLog: no se pudo anotar el uso: ' . class_basename($e) . ' - ' . mb_substr($e->getMessage(), 0, 160));
        }
    }

    /** Dólares de transcribir `seconds` de audio (con separación de voces si se pidió). */
    public static function transcriptionCost(string $provider, string $model, int $seconds, bool $diarized): float
    {
        if ($provider === '' || $seconds <= 0) {
            return 0.0;
        }
        $perMinute = self::rate($provider, $model, 'audio_minute') + ($diarized ? self::rate($provider, $model, 'diarization_minute') : 0.0);

        return round(($seconds / 60) * $perMinute, 6);
    }

    /** Dólares de estructurar la nota según los tokens que entraron y salieron. */
    public static function structuringCost(string $provider, string $model, int $in, int $out): float
    {
        if ($provider === '' || ($in <= 0 && $out <= 0)) {
            return 0.0;
        }

        return round(($in / 1_000_000) * self::rate($provider, $model, 'input_million_tokens')
            + ($out / 1_000_000) * self::rate($provider, $model, 'output_million_tokens'), 6);
    }

    /** Tarifa del modelo exacto; si no hay, la del proveedor (modelo vacío); si tampoco, 0 (el costo queda sin estimar). */
    public static function rate(string $provider, string $model, string $unit): float
    {
        try {
            $row = DB::table('ai_rates')->where('provider', $provider)->where('unit', $unit)->whereIn('model', array_unique([$model, '']))
                ->orderByRaw("model = '' asc")->first();

            return $row ? (float) $row->usd : 0.0;
        } catch (\Throwable) {
            return 0.0;
        }
    }
}
