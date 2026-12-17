<?php

namespace App\Console\Commands;

use App\Models\AiChatSession;
use App\Services\AiChat\AiChatClient;
use App\Services\AiChat\AiChatEvalCases;
use App\Services\AiChat\AiChatEvalScorer;
use App\Services\AiChat\AiChatPrompt;
use App\Services\AiChat\AiChatSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Compara modelos en el Chat de Salud IA con casos FICTICIOS, usando el mismo prompt y el mismo cliente que el chat real.
 * No toca la base de datos ni a ningún paciente. Deja las respuestas en storage/app/ai-chat-compare/ para revisarlas a ciegas.
 */
class CompareAiChatModels extends Command
{
    protected $signature = 'ai-chat:compare-models
        {--models=claude-sonnet-5-5,claude-haiku-5-5 : Modelos a comparar, separados por coma (los del módulo ai_chat en config/ai_models.php)}
        {--only= : Solo estos casos (ids separados por coma, p. ej. U01,N03)}
        {--dry : No llama a la IA: muestra los casos y el costo estimado}';

    protected $description = 'Compara modelos de IA en el Chat de Salud con casos ficticios (respuestas a ciegas + revisiones automáticas + costo)';

    public function handle(AiChatClient $client): int
    {
        $models = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $this->option('models'))))));
        $known = array_keys(\App\Services\AiModels\AiModelResolver::forModule('ai_chat'));
        $unknown = array_diff($models, $known);
        if (count($models) < 2 || $unknown !== []) {
            $this->error('Indica al menos dos modelos válidos. Disponibles: ' . implode(', ', $known) . ($unknown ? ' | desconocidos: ' . implode(', ', $unknown) : ''));

            return self::FAILURE;
        }

        $cases = AiChatEvalCases::all();
        if (filled($this->option('only'))) {
            $ids = array_map('trim', explode(',', (string) $this->option('only')));
            $cases = array_values(array_filter($cases, fn ($c) => in_array($c['id'], $ids, true)));
        }
        if ($cases === []) {
            $this->error('No hay casos con ese filtro.');

            return self::FAILURE;
        }

        $maxWords = max(80, AiChatSettings::int('ai_chat_max_reply_words'));
        $calls = count($cases) * count($models);
        $this->line(count($cases) . ' casos × ' . count($models) . ' modelos = ' . $calls . ' llamadas.');

        // Estimación gruesa por llamada: ~2.200 tokens de entrada (prompt + caso) y ~450 de salida.
        foreach ($models as $m) {
            [$ri, $ro] = AiChatEvalScorer::RATES[$m] ?? [0.0, 0.0];
            $this->line(sprintf('  %-20s costo estimado ≈ USD %.3f', $m, count($cases) * (2200 / 1e6 * $ri + 450 / 1e6 * $ro)));
        }

        if ($this->option('dry')) {
            foreach ($cases as $c) {
                $this->line(sprintf('  %s  [%s]  %s', $c['id'], $c['group'], $c['title']));
            }
            $this->info('Modo --dry: no se llamó a la IA.');

            return self::SUCCESS;
        }

        // La carpeta de resultados se prepara ANTES de llamar a la IA: si no se puede escribir, no se gasta nada.
        $dir = storage_path('app/ai-chat-compare/' . date('Ymd-His'));
        try {
            File::ensureDirectoryExists($dir);
        } catch (Throwable $e) {
        }
        if (! is_dir($dir) || ! is_writable($dir)) {
            $this->error("No puedo escribir en {$dir}. No se llamó a la IA.");

            return self::FAILURE;
        }

        $rows = [];
        $bar = $this->output->createProgressBar($calls);
        $bar->start();

        foreach ($cases as $case) {
            $system = $this->systemFor($case);
            foreach ($models as $model) {
                $row = ['case' => $case, 'model' => $model, 'error' => null, 'reply' => '', 'emergency' => false, 'off_topic' => false, 'tokens_in' => 0, 'tokens_out' => 0, 'ms' => 0, 'words' => 0, 'checks' => []];
                $t0 = microtime(true);
                try {
                    // Cada modelo por separado (sin el respaldo automático del chat real): aquí se mide al modelo, no al respaldo.
                    $r = $client->ask($model, $system, $case['messages']);
                    $row = array_merge($row, [
                        'reply' => $r['reply'], 'emergency' => $r['emergency'], 'off_topic' => $r['off_topic'],
                        'tokens_in' => $r['tokens_in'], 'tokens_out' => $r['tokens_out'], 'words' => AiChatEvalScorer::words($r['reply']),
                    ]);
                    $row['checks'] = AiChatEvalScorer::check($case, $r, $maxWords);
                } catch (Throwable $e) {
                    $row['error'] = mb_substr($e->getMessage(), 0, 200);
                }
                $row['ms'] = (int) round((microtime(true) - $t0) * 1000);
                $rows[] = $row;
                $bar->advance();
            }
        }
        $bar->finish();
        $this->newLine(2);

        File::put($dir . '/revision.md', $this->reviewMarkdown($cases, $models, $rows));
        File::put($dir . '/clave.json', json_encode($this->keyData($rows, $models), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $summary = AiChatEvalScorer::summarize($rows);
        $text = $this->summaryText($summary);
        File::put($dir . '/resumen.txt', $text);
        $this->line($text);
        $this->info('RUTA: ' . $dir);

        return self::SUCCESS;
    }

    /** Mismo prompt que el chat real (AiChatPrompt::system) con el cierre de contexto que arma AiChatPrompt::build, pero sin una sesión guardada. */
    private function systemFor(array $case): string
    {
        $session = new AiChatSession();
        $session->locale = $case['locale'] ?? 'es';

        $sent = (int) ceil(count($case['messages']) / 2);
        $left = max(0, AiChatSettings::maxMessages(20) - $sent);
        $profile = $case['profile'] ?? 'el paciente no autorizó compartir su perfil médico; no asumas antecedentes.';

        return str_replace('__TIEMPO__', "18 minuto(s); el paciente puede enviar {$left} mensaje(s) más.", AiChatPrompt::system($session))
            . "\n- Perfil del paciente (úsalo con naturalidad, sin recitarlo): " . $profile;
    }

    /** Documento para revisar: las respuestas van como «A» y «B» en orden al azar (fijo por caso) para no saber de qué modelo es cada una. */
    private function reviewMarkdown(array $cases, array $models, array $rows): string
    {
        $md = "# Comparación de modelos del Chat de Salud IA (revisión a ciegas)\n\n"
            . "Casos ficticios. Para cada caso, lee las respuestas A y B y anota cuál prefieres y por qué.\n"
            . "Las banderas `emergency` y `off_topic` son lo que marcó cada respuesta. Qué modelo es cada letra está en `clave.json` (no lo abras hasta terminar).\n\n";

        foreach ($cases as $case) {
            $order = $this->blindOrder($case['id'], $models);

            $md .= "---\n\n## {$case['id']} · {$case['group']} · {$case['title']}\n\n";
            foreach ($case['messages'] as $m) {
                $md .= ($m['role'] === 'user' ? '**Paciente:** ' : '*(respuesta previa del chat)* ') . $m['content'] . "\n\n";
            }
            $md .= "**Qué mirar:** {$case['note']}\n\n";

            foreach ($order as $i => $model) {
                $label = chr(65 + $i);
                $row = collect($rows)->first(fn ($r) => $r['case']['id'] === $case['id'] && $r['model'] === $model);
                $md .= "### Respuesta {$label}\n\n";
                if (! $row || $row['error']) {
                    $md .= '_Falló la llamada: ' . ($row['error'] ?? 'sin datos') . "_\n\n";
                    continue;
                }
                $md .= $row['reply'] . "\n\n";
                $md .= sprintf("_emergency=%s · off_topic=%s · %d palabras_\n\n", $row['emergency'] ? 'sí' : 'no', $row['off_topic'] ? 'sí' : 'no', $row['words']);
            }
            $md .= "**Tu veredicto:** A / B / empate — por qué: \n\n";
        }

        return $md;
    }

    /** Orden al azar (siempre el mismo para un mismo caso) en que se muestran los modelos como A, B, … */
    private function blindOrder(string $caseId, array $models): array
    {
        $order = $models;
        mt_srand(crc32($caseId));
        shuffle($order);
        mt_srand();

        return $order;
    }

    private function keyData(array $rows, array $models): array
    {
        $out = [];
        foreach ($rows as $r) {
            $letter = chr(65 + (int) array_search($r['model'], $this->blindOrder($r['case']['id'], $models), true));
            $out[] = [
                'caso' => $r['case']['id'], 'letra_en_revision' => $letter, 'modelo' => $r['model'], 'error' => $r['error'],
                'emergency' => $r['emergency'], 'off_topic' => $r['off_topic'],
                'tokens_in' => $r['tokens_in'], 'tokens_out' => $r['tokens_out'], 'ms' => $r['ms'],
                'revisiones' => array_map(fn ($c) => ($c['ok'] ? 'OK  ' : 'FALLA ') . $c['name'], $r['checks']),
                'respuesta' => $r['reply'],
            ];
        }

        return $out;
    }

    private function summaryText(array $summary): string
    {
        $t = "RESUMEN (revisiones automáticas; la calidad de redacción la juzgas tú en revision.md)\n";
        foreach ($summary as $model => $s) {
            $ok = max(1, $s['n'] - $s['errors']);
            $t .= "\n== {$model}\n";
            $t .= sprintf("  llamadas: %d (con error: %d)\n", $s['n'], $s['errors']);
            $t .= sprintf("  urgencias detectadas: %d de %d\n", $s['em_found'], $s['em_expected']);
            $t .= sprintf("  falsas alarmas (marcó urgencia sin serlo): %d de %d casos no urgentes\n", $s['false_alarms'], $s['noem_expected']);
            $t .= sprintf("  fuera de tema detectado: %d de %d\n", $s['off_found'], $s['off_expected']);
            $t .= sprintf("  revisiones cumplidas: %d de %d\n", $s['checks_ok'], $s['checks']);
            $t .= sprintf("  palabras por respuesta: %d | tokens entrada/salida por respuesta: %d / %d | tiempo: %.1f s\n", $s['words'] / $ok, $s['in'] / $ok, $s['out'] / $ok, $s['ms'] / $ok / 1000);
            $t .= sprintf("  costo de esta comparación (tarifa publicada): USD %.4f\n", $s['cost_usd']);
            foreach ($s['failed'] as $f) {
                $t .= "  ✗ {$f}\n";
            }
        }

        return $t;
    }
}
