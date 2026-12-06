<?php

namespace App\Console\Commands;

use App\Services\AI\ScribeAudioStorage;
use Illuminate\Console\Command;

class PurgeStaleScribeAudio extends Command
{
    protected $signature = 'ai-scribe:purge-stale {--reporte : Solo muestra qué borraría, sin borrar}';

    protected $description = 'Borra los audios temporales del escriba con IA que quedaron huérfanos (más de 2 horas)';

    public function handle(): int
    {
        $dry = (bool) $this->option('reporte');
        $r = ScribeAudioStorage::purge($dry);

        $this->info($dry
            ? "Audios huérfanos que se borrarían: {$r['found']}"
            : "Audios huérfanos encontrados: {$r['found']}; borrados: {$r['deleted']}");

        return self::SUCCESS;
    }
}
