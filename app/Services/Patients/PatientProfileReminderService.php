<?php

declare(strict_types=1);

namespace App\Services\Patients;

use App\Mail\PatientProfileReminderMail;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\PatientProfileReminder;
use App\Support\Tz;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * ÚNICA fuente de las reglas de los recordatorios «completa tu perfil». El comando solo la invoca.
 * Dos tipos: periódico (tope por mes, separación mínima, tope de por vida) y el especial antes de una cita (una vez por cita).
 * Todos los límites viven en PatientProfileSettings (admin). Respeta la baja del paciente y se detiene al llegar a la meta.
 */
final class PatientProfileReminderService
{
    public const KIND_ALL = 'all';

    /** Enlace de baja firmado (no vence): un clic y listo, sin iniciar sesión. */
    public static function unsubscribeUrl(int $patientId): string
    {
        return URL::signedRoute('patient.profile.unsubscribe', ['patient' => $patientId]);
    }

    public static function resubscribeUrl(int $patientId): string
    {
        return URL::signedRoute('patient.profile.resubscribe', ['patient' => $patientId]);
    }

    /** ¿La cita empieza dentro de las próximas $hours horas (y todavía no pasó)? */
    public static function appointmentInWindow(Carbon $start, Carbon $now, int $hours): bool
    {
        return $start->greaterThan($now) && $start->lessThanOrEqualTo($now->copy()->addHours($hours));
    }

    /**
     * Pacientes a quienes toca el recordatorio periódico hoy.
     * @return array<int,array{patient:Patient,percent:int}>
     */
    public function duePeriodic(?int $limit = null): array
    {
        $limit ??= PatientProfileSettings::remindersPerRun();
        $now = now();
        $perMonth = PatientProfileSettings::remindersPerMonth();
        $minDays = PatientProfileSettings::remindersMinDays();
        $maxTotal = PatientProfileSettings::remindersMaxTotal();
        $stop = PatientProfileSettings::remindersStopPercent();
        $monthStart = now(Tz::business())->startOfMonth()->timezone(config('app.timezone'))->format('Y-m-d H:i:s');
        $registeredBefore = $now->copy()->subDays(PatientProfileSettings::remindersFirstAfterDays());
        $out = [];

        Patient::query()
            ->where(fn ($q) => $q->where('active', true)->orWhereNull('active'))
            ->whereNull('profile_reminders_unsubscribed_at')
            ->whereHas('user', fn ($q) => $q->where('role', 'patient')->where('created_at', '<=', $registeredBefore))
            ->with('user')
            ->orderBy('id')
            ->chunkById(200, function ($chunk) use (&$out, $limit, $now, $perMonth, $minDays, $maxTotal, $stop, $monthStart) {
                $stats = PatientProfileReminder::query()
                    ->whereIn('patient_id', $chunk->pluck('id'))
                    ->selectRaw(
                        "patient_id, max(sent_at) as last_sent, " .
                        "sum(case when kind = 'periodic' then 1 else 0 end) as total, " .
                        "sum(case when kind = 'periodic' and sent_at >= ? then 1 else 0 end) as in_month",
                        [$monthStart]
                    )
                    ->groupBy('patient_id')
                    ->get()
                    ->keyBy('patient_id');

                foreach ($chunk as $patient) {
                    if (count($out) >= $limit) {
                        return false;
                    }
                    $s = $stats->get($patient->id);
                    if ($s) {
                        if ((int) $s->in_month >= $perMonth) continue;
                        if ($maxTotal > 0 && (int) $s->total >= $maxTotal) continue;
                        if ($s->last_sent && Carbon::parse($s->last_sent)->greaterThan($now->copy()->subDays($minDays))) continue;
                    }
                    $percent = PatientProfileScore::for($patient)['percent'];
                    if ($percent >= $stop) continue;
                    $out[] = ['patient' => $patient, 'percent' => $percent];
                }

                return true;
            });

        return $out;
    }

    /**
     * Citas confirmadas que empiezan pronto con un paciente cuyo perfil no está completo (una vez por cita).
     * @return array<int,array{patient:Patient,appointment:Appointment,percent:int}>
     */
    public function duePreAppointment(?int $limit = null): array
    {
        $limit ??= PatientProfileSettings::remindersPerRun();
        $hours = PatientProfileSettings::preAppointmentHours();
        $stop = PatientProfileSettings::remindersStopPercent();
        $now = now();
        $out = [];

        $appointments = Appointment::query()
            ->where('status', 'confirmed')
            ->whereBetween('date', [$now->copy()->subDay()->toDateString(), $now->copy()->addHours($hours)->addDay()->toDateString()])
            ->with(['patient.user', 'doctor.user'])
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        foreach ($appointments as $a) {
            if (count($out) >= $limit) {
                break;
            }
            $patient = $a->patient;
            if (!$patient || !$patient->user || $patient->profile_reminders_unsubscribed_at) continue;
            if ($patient->active === false || $patient->active === 0) continue;

            try {
                $start = Carbon::parse(substr((string) $a->date, 0, 10) . ' ' . $a->start_time, $a->timezone ?: config('app.timezone'));
            } catch (Throwable) {
                continue;
            }
            if (!self::appointmentInWindow($start, $now, $hours)) continue;

            $already = PatientProfileReminder::where('kind', PatientProfileReminder::KIND_PRE_APPOINTMENT)->where('appointment_id', $a->id)->exists();
            if ($already) continue;

            $percent = PatientProfileScore::for($patient)['percent'];
            if ($percent >= $stop) continue;

            $out[] = ['patient' => $patient, 'appointment' => $a, 'percent' => $percent];
        }

        return $out;
    }

    /**
     * @return array{dry:bool,skipped:?string,periodic:int,pre_appointment:int}
     */
    public function run(string $kind = self::KIND_ALL, bool $dry = false): array
    {
        $r = ['dry' => $dry, 'skipped' => null, 'periodic' => 0, 'pre_appointment' => 0];

        if (!$dry && !PatientProfileSettings::remindersEnabled()) {
            $r['skipped'] = 'disabled';

            return $r;
        }

        $budget = PatientProfileSettings::remindersPerRun();

        if (in_array($kind, [self::KIND_ALL, 'pre-appointment'], true) && PatientProfileSettings::preAppointmentEnabled()) {
            foreach ($this->duePreAppointment($budget) as $d) {
                if ($dry || $this->send($d['patient'], PatientProfileReminder::KIND_PRE_APPOINTMENT, $d['percent'], $d['appointment']->id)) {
                    $r['pre_appointment']++;
                }
            }
            $budget = max(0, $budget - $r['pre_appointment']);
        }

        if (in_array($kind, [self::KIND_ALL, 'periodic'], true) && $budget > 0) {
            foreach ($this->duePeriodic($budget) as $d) {
                if ($dry || $this->send($d['patient'], PatientProfileReminder::KIND_PERIODIC, $d['percent'], null)) {
                    $r['periodic']++;
                }
            }
        }

        return $r;
    }

    /** Registra y pone el correo en cola. Si no se pudo encolar, no queda registro (se reintenta mañana). */
    private function send(Patient $patient, string $kind, int $percent, ?int $appointmentId): bool
    {
        $email = $patient->user?->email;
        if (!$email) {
            return false;
        }

        $row = PatientProfileReminder::create([
            'patient_id' => $patient->id, 'kind' => $kind, 'appointment_id' => $appointmentId,
            'percent' => $percent, 'sent_at' => now(),
        ]);

        try {
            Mail::to($email)->queue(new PatientProfileReminderMail((int) $patient->id, $kind, $appointmentId));

            return true;
        } catch (Throwable $e) {
            $row->delete();
            Log::error('Recordatorio de perfil: no se pudo encolar', ['patient_id' => $patient->id, 'kind' => $kind, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
