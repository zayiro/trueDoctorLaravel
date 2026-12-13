<?php

namespace App\Console\Commands;

use App\Services\Questions\QuestionCatalog;
use App\Services\Questions\QuestionLifecycle;
use App\Services\Questions\QuestionRetention;
use Illuminate\Console\Command;

class PurgeQuestions extends Command
{
    protected $signature = 'questions:purge {--dry-run : Solo cuenta lo que eliminaría}';

    protected $description = 'Mantenimiento de preguntas: borra sin confirmar y rechazadas vencidas, cierra la ventana de avisos, vence las sin respuesta y retira datos de médicos borrados';

    public function handle(QuestionRetention $retention, QuestionLifecycle $lifecycle, QuestionCatalog $catalog): int
    {
        $dry = (bool) $this->option('dry-run');
        $a   = $retention->purgeUnverified($dry);
        $b   = $retention->purgeRejected($dry);

        $c   = $retention->scrubErasedDoctors($dry);
        $l   = $lifecycle->run($dry);
        $s   = $dry ? 0 : $catalog->backfillSlugs();

        if ($a > 0 || $b > 0 || $c > 0 || $l['closed'] > 0 || $l['expired'] > 0 || $s > 0 || $dry) {
            $this->line(($dry ? 'Se procesarían' : 'Procesadas') . " — sin confirmar: {$a}, rechazadas/vencidas: {$b}, respuestas anonimizadas: {$c}, ventanas cerradas: {$l['closed']} (resúmenes: {$l['summaries']}), sin respuesta vencidas: {$l['expired']}, páginas públicas nuevas: {$s}");
        }

        return self::SUCCESS;
    }
}
