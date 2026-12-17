<?php

declare(strict_types=1);

namespace App\Services\PatientReport;

use App\Services\AI\AiJsonClient;
use App\Services\AI\ScribeUsageLog;
use App\Services\AiModels\AiModelResolver;
use RuntimeException;
use Throwable;

/**
 * Llama a la IA con los datos ya preparados (PatientReportData::build). El modelo sale de AiModelResolver::reportPlan()
 * (panel del admin, o el mismo del informe de laboratorio); si el principal falla, prueba el de respaldo.
 */
class PatientReportGenerator
{
    /**
     * @param  array<string,mixed> $payload
     * @return array{data: array, provider: string, model: string, tokens_in: int, tokens_out: int, cost_usd: float}
     *
     * @throws RuntimeException si fallan todos los proveedores (el mensaje no contiene datos del paciente)
     */
    public function generate(array $payload): array
    {
        $plan = AiModelResolver::reportPlan();
        $client = app(AiJsonClient::class);
        $errors = [];

        foreach ($plan['order'] as $provider) {
            $model = $plan['models'][$provider];
            try {
                $res = $client->complete($provider, $model, PatientReportText::systemPrompt(PatientReportSettings::promptTexts()), PatientReportText::userMessage($payload), PatientReportText::schema(), 'informe_clinico');

                return [
                    'data'       => PatientReportText::normalize($res['data']),
                    'provider'   => $provider,
                    'model'      => $model,
                    'tokens_in'  => (int) $res['tokens_in'],
                    'tokens_out' => (int) $res['tokens_out'],
                    // ai_rates guarda la tarifa de Claude bajo el proveedor «anthropic» (como AiRegistry).
                    'cost_usd'   => ScribeUsageLog::structuringCost($provider === 'claude' ? 'anthropic' : $provider, $model, (int) $res['tokens_in'], (int) $res['tokens_out']),
                ];
            } catch (Throwable $e) {
                $errors[] = $provider . ': ' . mb_substr($e->getMessage(), 0, 80);
            }
        }

        throw new RuntimeException('Todos los proveedores de IA fallaron: ' . implode(' | ', $errors));
    }
}
