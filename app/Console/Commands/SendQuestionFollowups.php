<?php

namespace App\Console\Commands;

use App\Services\Questions\QuestionFollowups;
use Illuminate\Console\Command;

class SendQuestionFollowups extends Command
{
    protected $signature = 'questions:followups {--dry-run : Solo cuenta lo que enviaría, sin enviar ni borrar nada}';

    protected $description = 'Correos de seguimiento de «Preguntas y respuestas» (solo a quien los autorizó), con baja, y limpieza de registros terminados';

    public function handle(QuestionFollowups $service): int
    {
        $dry = (bool) $this->option('dry-run');
        $r   = $service->run($dry);

        if (! QuestionFollowups::sendingEnabled()) {
            $this->line('Seguimiento apagado en el admin (Preguntas y respuestas → Seguimiento autorizado). No se envió nada; registros terminados borrados: ' . $r['purged'] . '.');

            return self::SUCCESS;
        }

        $this->line(($dry ? 'Se enviarían' : 'Enviados') . ": {$r['sent']} · pasos saltados por vencidos: {$r['skipped']} · secuencias cerradas: {$r['finished']} · registros borrados: {$r['purged']}");

        return self::SUCCESS;
    }
}
