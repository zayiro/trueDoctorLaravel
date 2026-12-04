<?php

namespace App\Console\Commands;

use App\Services\DoctorAi\DoctorAiPurge;
use Illuminate\Console\Command;

class PurgeDoctorAiChats extends Command
{
    protected $signature = 'doctor-ai:purge';

    protected $description = 'Borra el contenido de los chats del asistente clínico de citas ya terminadas';

    public function handle(DoctorAiPurge $purge): int
    {
        $n = $purge->run();
        $this->info("Chats purgados: {$n}");

        return self::SUCCESS;
    }
}
