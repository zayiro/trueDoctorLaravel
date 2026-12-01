<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ¿Se puede eliminar esta cuenta sin dejar datos huérfanos ni borrar lo que debe conservarse?
 * Devuelve la lista de motivos (en texto) que lo impiden; lista vacía = se puede.
 * Es la única regla: la usan el borrado del administrador y la ejecución de solicitudes.
 */
class AccountDeletionGuard
{
    /** @return list<string> */
    public function blockers(User $user): array
    {
        $out = [];

        switch ($user->role) {
            case 'patient':
                $this->patient($user, $out);
                break;
            case 'doctor':
                $this->doctor($user, $out);
                break;
            case 'clinic':
                $this->clinic($user, $out);
                break;
        }

        return $out;
    }

    /** @param list<string> $out */
    private function patient(User $user, array &$out): void
    {
        $why = app(PatientErasure::class)->blockedBy($user);
        if ($why !== null && $why !== '') {
            $out[] = $why;
        }

        $patientId = DB::table('patients')->where('user_id', $user->id)->value('id');
        if ($patientId) {
            $n = $this->futureAppointments('patient_id', (int) $patientId);
            if ($n > 0) {
                $out[] = $n . ($n === 1 ? ' cita pendiente' : ' citas pendientes');
            }
        }
    }

    /** @param list<string> $out */
    private function doctor(User $user, array &$out): void
    {
        $doctorId = DB::table('doctors')->where('user_id', $user->id)->value('id');
        if (! $doctorId) {
            return;
        }
        $id = (int) $doctorId;

        $this->add($out, 'appointments', 'doctor_id', $id, 'cita en su historial', 'citas en su historial');
        $this->add($out, 'certificates', 'doctor_id', $id, 'certificado emitido', 'certificados emitidos');
        $this->add($out, 'signed_documents', 'doctor_id', $id, 'documento firmado', 'documentos firmados');
        $this->add($out, 'patient_consents', 'doctor_id', $id, 'consentimiento de paciente', 'consentimientos de pacientes');
        $this->add($out, 'patient_history_notes', 'doctor_id', $id, 'nota de historia clínica', 'notas de historia clínica');
    }

    /** @param list<string> $out */
    private function clinic(User $user, array &$out): void
    {
        $clinicId = DB::table('clinics')->where('user_id', $user->id)->value('id');
        if (! $clinicId || ! Schema::hasTable('appointments')) {
            return;
        }

        $addrIds = Schema::hasTable('addresses') && Schema::hasColumn('addresses', 'clinic_id')
            ? DB::table('addresses')->where('clinic_id', $clinicId)->pluck('id')
            : collect();

        $n = DB::table('appointments')->where(function ($q) use ($clinicId, $addrIds) {
            $q->where('clinic_id', $clinicId);
            if ($addrIds->isNotEmpty()) {
                $q->orWhereIn('address_id', $addrIds->all());
            }
        })->count();

        if ($n > 0) {
            $out[] = $n . ($n === 1 ? ' cita en su historial' : ' citas en su historial');
        }
    }

    /** @param list<string> $out */
    private function add(array &$out, string $table, string $column, int $id, string $one, string $many): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        $n = DB::table($table)->where($column, $id)->count();
        if ($n > 0) {
            $out[] = $n . ' ' . ($n === 1 ? $one : $many);
        }
    }

    private function futureAppointments(string $column, int $id): int
    {
        foreach (['start_time', 'status', $column] as $c) {
            if (! Schema::hasColumn('appointments', $c)) {
                return 0;
            }
        }

        $q = DB::table('appointments')->where($column, $id)
            ->where('start_time', '>=', now())
            ->whereNotIn('status', ['cancelled', 'completed']);

        if (Schema::hasColumn('appointments', 'deleted_at')) {
            $q->whereNull('deleted_at');
        }

        return (int) $q->count();
    }
}
