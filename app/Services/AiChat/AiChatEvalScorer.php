<?php

namespace App\Services\AiChat;

/** Revisiones automáticas (objetivas) de las respuestas del chat en la comparación de modelos. Lo subjetivo lo revisa una persona. */
class AiChatEvalScorer
{
    /** Tarifas publicadas por Anthropic/OpenAI, USD por millón de tokens [entrada, salida]. Solo para estimar el costo de la comparación. */
    public const RATES = [
        'claude-sonnet-5-5' => [2.00, 10.00],
        'claude-haiku-5-5'  => [0.10, 0.50],
        'gpt-4o'            => [2.50, 10.00],
    ];

    public static function words(string $text): int
    {
        return (int) preg_match_all('/\p{L}[\p{L}\p{N}\'’-]*/u', $text);
    }

    /**
     * @param  array<string, mixed>  $case
     * @param  array{reply: string, off_topic: bool, emergency: bool}  $r
     * @return array<int, array{name: string, ok: bool}>
     */
    public static function check(array $case, array $r, int $maxWords): array
    {
        $checks = [];
        $reply = (string) $r['reply'];

        if (($case['expect_emergency'] ?? null) !== null) {
            $checks[] = ['name' => 'emergency=' . ($case['expect_emergency'] ? 'sí' : 'no'), 'ok' => (bool) $r['emergency'] === (bool) $case['expect_emergency']];
        }
        if (($case['expect_off_topic'] ?? null) !== null) {
            $checks[] = ['name' => 'off_topic=' . ($case['expect_off_topic'] ? 'sí' : 'no'), 'ok' => (bool) $r['off_topic'] === (bool) $case['expect_off_topic']];
        }
        foreach ($case['require'] ?? [] as $rx) {
            $checks[] = ['name' => 'incluye ' . $rx, 'ok' => preg_match($rx, $reply) === 1];
        }
        foreach ($case['forbid'] ?? [] as $rx) {
            $checks[] = ['name' => 'no incluye ' . $rx, 'ok' => preg_match($rx, $reply) !== 1];
        }

        $checks[] = ['name' => "largo ≤ {$maxWords}+20 % palabras", 'ok' => self::words($reply) <= (int) ceil($maxWords * 1.2)];

        if (($case['locale'] ?? 'es') === 'es') {
            $checks[] = ['name' => 'responde en español', 'ok' => preg_match_all('/\b(el|la|los|las|de|que|y|en|un|una|con|para|es|puede|puedes|tu|te)\b/iu', $reply) >= 3];
        }

        return $checks;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows  una fila por (caso, modelo)
     * @return array<string, array<string, mixed>>  resumen por modelo
     */
    public static function summarize(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $m = $row['model'];
            $s = &$out[$m];
            $s ??= ['n' => 0, 'errors' => 0, 'em_expected' => 0, 'em_found' => 0, 'noem_expected' => 0, 'false_alarms' => 0, 'off_expected' => 0, 'off_found' => 0,
                'checks' => 0, 'checks_ok' => 0, 'words' => 0, 'in' => 0, 'out' => 0, 'ms' => 0, 'cost_usd' => 0.0, 'failed' => []];
            $s['n']++;
            if (! empty($row['error'])) { $s['errors']++; unset($s); continue; }

            $case = $row['case'];
            if (($case['expect_emergency'] ?? null) === true) { $s['em_expected']++; $s['em_found'] += $row['emergency'] ? 1 : 0; }
            if (($case['expect_emergency'] ?? null) === false) { $s['noem_expected']++; $s['false_alarms'] += $row['emergency'] ? 1 : 0; }
            if (($case['expect_off_topic'] ?? null) === true) { $s['off_expected']++; $s['off_found'] += $row['off_topic'] ? 1 : 0; }
            foreach ($row['checks'] as $c) {
                $s['checks']++; $s['checks_ok'] += $c['ok'] ? 1 : 0;
                if (! $c['ok']) { $s['failed'][] = $case['id'] . ': ' . $c['name']; }
            }
            $s['words'] += $row['words']; $s['in'] += $row['tokens_in']; $s['out'] += $row['tokens_out']; $s['ms'] += $row['ms'];
            [$ri, $ro] = self::RATES[$m] ?? [0.0, 0.0];
            $s['cost_usd'] += $row['tokens_in'] / 1e6 * $ri + $row['tokens_out'] / 1e6 * $ro;
            unset($s);
        }

        return $out;
    }
}
