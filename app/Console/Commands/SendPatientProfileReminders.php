<?php

namespace App\Console\Commands;

use App\Services\Patients\PatientProfileReminderService;
use Illuminate\Console\Command;

class SendPatientProfileReminders extends Command
{
    protected $signature = 'patients:profile-reminders {--kind=all : all, periodic o pre-appointment} {--dry-run : Solo cuenta a quién se le enviaría, sin enviar nada}';

    protected $description = 'Recordatorios por correo para que el paciente complete su perfil clínico (tope mensual, baja y aviso antes de la cita)';

    public function handle(PatientProfileReminderService $service): int
    {
        $kind = (string) $this->option('kind');
        if (!in_array($kind, ['all', 'periodic', 'pre-appointment'], true)) {
            $this->error('--kind debe ser all, periodic o pre-appointment.');

            return self::INVALID;
        }

        $dry = (bool) $this->option('dry-run');
        $r = $service->run($kind, $dry);

        if ($r['skipped'] === 'disabled') {
            $this->line('Recordatorios apagados en el admin (/admin/patient-profile). No se envió nada.');

            return self::SUCCESS;
        }

        $verb = $dry ? 'Recibirían' : 'Enviados';
        $this->line("Recordatorios de perfil — {$verb}: {$r['periodic']} periódicos y {$r['pre_appointment']} antes de cita.");

        return self::SUCCESS;
    }
}
