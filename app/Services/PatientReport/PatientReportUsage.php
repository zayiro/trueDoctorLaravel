<?php

declare(strict_types=1);

namespace App\Services\PatientReport;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Único lugar que anota y resume el costo de los informes con IA (tabla patient_ai_report_runs, sin datos de pacientes).
 * record() jamás lanza: un fallo al anotar no puede romper el informe.
 */
final class PatientReportUsage
{
    /** @param array{provider:string,model:string,tokens_in:int,tokens_out:int,cost_usd:float} $res resultado de PatientReportGenerator::generate() */
    public static function record(array $res): void
    {
        try {
            DB::table('patient_ai_report_runs')->insert([
                'provider'   => (string) $res['provider'],
                'model'      => (string) $res['model'],
                'tokens_in'  => (int) $res['tokens_in'],
                'tokens_out' => (int) $res['tokens_out'],
                'cost_usd'   => round((float) $res['cost_usd'], 6),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('patient_ai_report_usage: no se pudo anotar el costo: ' . class_basename($e));
        }
    }

    /** @return array{days:int,count:int,cost:float,avg:float,by_model:array<int,array{provider:string,model:string,n:int,cost:float}>} */
    public static function summary(int $days = 30): array
    {
        $out = ['days' => $days, 'count' => 0, 'cost' => 0.0, 'avg' => 0.0, 'by_model' => []];

        try {
            $q = DB::table('patient_ai_report_runs')->where('created_at', '>=', now()->subDays($days));
            $out['count'] = (int) (clone $q)->count();
            $out['cost'] = round((float) (clone $q)->sum('cost_usd'), 4);
            $out['avg'] = $out['count'] > 0 ? round($out['cost'] / $out['count'], 4) : 0.0;
            foreach ((clone $q)->selectRaw('provider, model, COUNT(*) as n, SUM(cost_usd) as cost')->groupBy('provider', 'model')->orderByDesc('n')->get() as $r) {
                $out['by_model'][] = ['provider' => (string) $r->provider, 'model' => (string) $r->model, 'n' => (int) $r->n, 'cost' => round((float) $r->cost, 4)];
            }
        } catch (Throwable) {
            // sin tabla todavía: resumen vacío
        }

        return $out;
    }
}
