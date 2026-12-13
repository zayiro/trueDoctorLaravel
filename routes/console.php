<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Jobs\ProcessPendingZoomMeetings;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Cache;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Le dice a Laravel que ejecute el Job cada 10 minutos.
// withoutOverlapping(): si una corrida anterior sigue activa (ej. Zoom respondió
// lento, o hay muchos pendientes), la siguiente NO arranca encima.
// El lock se libera automáticamente si el job se cae sin terminar; el segundo
// parámetro (en minutos) es un tope de seguridad por si el lock queda "pegado".
Schedule::job(new ProcessPendingZoomMeetings)
    ->everyTenMinutes()
    ->withoutOverlapping(15)
    ->onOneServer(); // si en algún momento tienes más de un servidor/EC2 corriendo el scheduler

    //se crea un archivo para usar 2gb de disco por si se acaba la RAM
    //La Swap RAM de 2GB (Ya configurada): Si el backup consume mucha memoria, la Swap absorberá el impacto impidiendo que MySQL se apague.
    //sudo dd if=/dev/zero of=/swapfile bs=1M count=2048


// Realiza un backup de la DB diariamente a las 12:00 AM y limpia los antiguos
Schedule::command('backup:clean')
    ->timezone('America/Bogota') // 👈 Crucial para que corra a tu hora local real
    ->daily()
    ->at('00:00')
    ->withoutOverlapping(); // Evita que se solapen si tarda de más

Schedule::command('backup:run --only-db')
    ->timezone('America/Bogota') // 👈 Crucial
    ->daily()
    ->at('00:05')
    ->withoutOverlapping();

// Limpia el caché de ciudades a las 3 AM diariamente
Schedule::call(function () {
    Cache::tags(['geonames_cities'])->flush();
    \Log::info('✅ Caché de ciudades limpiado exitosamente, info desde console.php');
})
->timezone('America/Bogota')
->daily()
->at('03:00')
->name('clear-cities-cache')
->withoutOverlapping();

//Marca como completadas las citas virtuales cuyo horario ya terminó, se ejecuta cada 5 minutos
Schedule::command('appointments:complete-expired')->everyFiveMinutes()->withoutOverlapping(5)->onOneServer();

// Citas sin pago a tiempo: libera el turno y avisa al paciente (no al doctor).
Schedule::command('appointments:expire-unpaid')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->onOneServer();

// Red de seguridad de pagos: consulta a la pasarela los pagos que se quedaron pendientes.
Schedule::command('payments:reconcile')
    ->everyFiveMinutes()
    ->withoutOverlapping(10)
    ->onOneServer();

// Datos sensibles: borra subidas abandonadas y archivos de órdenes sin pagar o ya analizadas.
Schedule::exec('sudo -n -u apache ' . PHP_BINARY . ' ' . base_path('artisan') . ' medical:purge-stale')->timezone('America/Bogota')->dailyAt('03:30')->withoutOverlapping()->onOneServer();
Schedule::exec('sudo -n -u apache ' . PHP_BINARY . ' ' . base_path('artisan') . ' skin:purge-stale')->timezone('America/Bogota')->dailyAt('03:40')->withoutOverlapping()->onOneServer();

// Base de geolocalización por IP (MaxMind GeoLite2-City): se actualiza cada semana (miércoles 4:10 AM).
// Corre como apache porque el archivo storage/app/geoip.mmdb le pertenece.
Schedule::exec('sudo -n -u apache ' . PHP_BINARY . ' ' . base_path('artisan') . ' geoip:update')
    ->timezone('America/Bogota')
    ->weeklyOn(3, '04:10')
    ->withoutOverlapping()
    ->onOneServer()
    ->onFailure(function () {
        \Log::error('❌ geoip:update falló, revisa storage/app/geoip.mmdb');
    });

// Borrador del lote de liquidaciones: viernes 6:00 a. m. (hora de Colombia), citas realizadas hasta el jueves.
Schedule::command('payouts:generate-batch')
    ->timezone('America/Bogota')
    ->weeklyOn(5, '06:00')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('ai-chat:close-sessions')->everyMinute()->withoutOverlapping(5)->onOneServer();

// Revisión de modelos de IA: corre a diario, pero el comando solo consulta a las APIs cada 15 días.
Schedule::command('ai-models:check')->dailyAt('07:30')->withoutOverlapping(10)->onOneServer();

Schedule::command('ai-chat:reports')->everyMinute()->withoutOverlapping(5)->onOneServer();

Schedule::command('ai-chat:reminders')->everyTenMinutes()->withoutOverlapping(10)->onOneServer();
Schedule::command('ai-chat:cleanup')->hourly()->withoutOverlapping(10)->onOneServer();
Schedule::command('ai-chat:purge')->dailyAt('03:20')->withoutOverlapping(30)->onOneServer();
Schedule::command('questions:purge')->hourly()->withoutOverlapping(10)->onOneServer();
// Correos de seguimiento autorizados de «Preguntas y respuestas» (apagados de fábrica; se encienden en el admin)
Schedule::command('questions:followups')->timezone('America/Bogota')->dailyAt('10:20')->withoutOverlapping(30)->onOneServer();

// Análisis de piel/exámenes que quedaron en "processing" porque el proceso murió: se marcan como fallidos.
Schedule::command('analyses:sweep-stuck')->everyTenMinutes()->withoutOverlapping(10)->onOneServer();

Schedule::command('ai:check-credits')->everyThirtyMinutes()->withoutOverlapping(10)->onOneServer();

// Avisos por correo al administrador (dashalerts): saldos y cobros
Schedule::command('alerts:send')->cron('5,35 * * * *')->withoutOverlapping(10)->onOneServer();

// Planes de suscripción (planreglas): baja a gratuito los vencidos y avisa 3 días antes
Schedule::command('plans:expire')->timezone('America/Bogota')->dailyAt('06:10')->withoutOverlapping(10)->onOneServer();

// Planes de suscripción (planpagos): limpia intentos de pago abandonados
Schedule::command('plans:cleanup')->timezone('America/Bogota')->dailyAt('06:20')->withoutOverlapping(10)->onOneServer();

// perfil clínico del paciente: recordatorios (apagados de fábrica; se encienden en /admin/patient-profile)
Schedule::command('patients:profile-reminders --kind=periodic')->timezone('America/Bogota')->dailyAt('10:00')->withoutOverlapping(30)->onOneServer();
Schedule::command('patients:profile-reminders --kind=pre-appointment')->timezone('America/Bogota')->hourlyAt(20)->between('07:00', '20:00')->withoutOverlapping(30)->onOneServer();

// Verificación ReTHUS: marca vencidas y avisa a quienes vencen pronto (cada día, hora de Colombia).
\Illuminate\Support\Facades\Schedule::command('rethus:check-expiry')->dailyAt('06:30')->timezone('America/Bogota');

// Cuentas de paciente que nunca se usaron: aviso a los 13 días, eliminación al día 14 (hora de Colombia). Para ver qué haría: php artisan accounts:cleanup --reporte
\Illuminate\Support\Facades\Schedule::command('accounts:cleanup')->timezone('America/Bogota')->dailyAt('04:30')->withoutOverlapping(30)->onOneServer();

// chatmed-a: borra el contenido de los chats del asistente clínico cuando la cita ya terminó
\Illuminate\Support\Facades\Schedule::command('doctor-ai:purge')->everyFiveMinutes()->withoutOverlapping(5)->onOneServer();

// Escriba con IA: borra los audios temporales que quedaron huérfanos (más de 2 horas). Corre como apache: la carpeta es suya.
Schedule::exec('sudo -n -u apache ' . PHP_BINARY . ' ' . base_path('artisan') . ' ai-scribe:purge-stale')->hourly()->withoutOverlapping()->onOneServer();

// informe clínico con IA del paciente: genera o actualiza los de quienes lo aceptaron (sin consentimientos no hace nada)
Schedule::command('patients:ai-reports')->timezone('America/Bogota')->dailyAt('05:40')->withoutOverlapping(30)->onOneServer();
