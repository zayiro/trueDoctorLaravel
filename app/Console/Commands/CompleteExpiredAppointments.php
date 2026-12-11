<?php

namespace App\Console\Commands;

use App\Services\Appointments\AppointmentClosure;
use Illuminate\Console\Command;

class CompleteExpiredAppointments extends Command
{
    protected $signature = 'appointments:complete-expired {--dry-run : Solo cuenta lo que haría, sin cambiar nada}';
    protected $description = 'Completa las citas virtuales que terminaron con consulta realizada y avisa de las que quedan por revisar';

    /** La regla vive en AppointmentClosure (la misma de la pantalla «Citas por cerrar»); aquí solo se ejecuta y se informa. */
    public function handle(AppointmentClosure $closure): int
    {
        $dry = (bool) $this->option('dry-run');
        $r   = $closure->run(null, $dry);

        $this->info(($dry ? '[simulación] ' : '') . "Completadas {$r['completed']} citas; {$r['review']} quedan en revisión ({$r['notified']} avisos nuevos); {$r['failed']} con error.");

        return self::SUCCESS;
    }
}
