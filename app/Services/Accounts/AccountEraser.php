<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Ejecuta la eliminación de una cuenta que ya pasó el plazo de espera. Solo la llama un administrador.
 * Mismo criterio que el borrado del panel de usuarios: nada se borra si AccountDeletionGuard encuentra datos que deben conservarse.
 *
 * Archivos: antes de borrar se junta la lista de los archivos propios de la cuenta (filesToPurge) y solo se eliminan
 * DESPUÉS de confirmada la eliminación: si el borrado fallara, no se pierde ningún archivo.
 */
class AccountEraser
{
    /** @throws DomainException si la cuenta no se puede eliminar (mensaje amable para el administrador) */
    public function erase(User $user): void
    {
        if ($user->role === 'admin') {
            throw new DomainException('Las cuentas de administrador no se eliminan desde las solicitudes.');
        }

        $why = app(AccountDeletionGuard::class)->blockers($user);
        if ($why !== []) {
            throw new DomainException('No se puede eliminar porque tiene: ' . implode(', ', $why) . '.');
        }

        $id = (int) $user->id;
        $email = (string) $user->email;
        $files = $this->filesToPurge($user);
        $doctorId = $user->role === 'doctor' ? DB::table('doctors')->where('user_id', $id)->value('id') : null;
        $clinicId = $user->role === 'clinic' ? DB::table('clinics')->where('user_id', $id)->value('id') : null;

        DB::transaction(function () use ($user, $doctorId, $clinicId) {
            if (method_exists($user, 'tokens')) {
                $user->tokens()->delete();
            }

            // Filas sueltas (sin llave foránea) de la galería y de tablas del perfil: se van con la cuenta.
            $this->deleteLooseRows($doctorId ? (int) $doctorId : null, $clinicId ? (int) $clinicId : null);

            switch ($user->role) {
                case 'patient':
                    $patient = $user->patient;
                    if ($patient) {
                        app(PatientErasure::class)->anonymizeAppointments($user, $patient);
                        $patient->delete();
                    }
                    break;
                case 'doctor':
                    $doctor = $user->doctor;
                    if ($doctor) {
                        $doctor->delete();
                    }
                    break;
                case 'clinic':
                    $clinic = $user->clinic;
                    if ($clinic) {
                        $clinic->delete();
                    }
                    break;
            }

            $user->delete();
        });

        // Solo después de confirmada la eliminación.
        $this->purge($files, $id);

        try {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $id)->delete();
            }
            if (Schema::hasTable('password_reset_tokens') && $email !== '') {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
            }
        } catch (Throwable $e) {
            Log::warning('account.erase.cleanup_failed', ['user_id' => $id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Archivos que pertenecen solo a esta cuenta. No incluye adjuntos de citas ni de historia clínica:
     * esos están protegidos por AccountDeletionGuard (si existen, la cuenta no se elimina).
     *
     * @return list<array{disk: string, path: string, dir: bool}>
     */
    public function filesToPurge(User $user): array
    {
        $files = [];
        $add = function (?string $disk, $path, bool $dir = false) use (&$files) {
            $path = is_string($path) ? trim($path) : '';
            if ($disk === null || $disk === '' || $path === '' || str_contains($path, '..') || str_starts_with($path, '/')) {
                return;
            }
            $files[] = ['disk' => $disk, 'path' => $path, 'dir' => $dir];
        };

        $default = (string) config('filesystems.default', 'public');
        $id = (int) $user->id;

        $add((string) config('jetstream.profile_photo_disk', 'public'), $user->profile_photo_path);

        $convIds = collect();
        $doctorId = $clinicId = $patientId = null;
        if ($user->role === 'doctor') {
            $doctorId = DB::table('doctors')->where('user_id', $id)->value('id');
        } elseif ($user->role === 'clinic') {
            $clinicId = DB::table('clinics')->where('user_id', $id)->value('id');
        } elseif ($user->role === 'patient') {
            $patientId = DB::table('patients')->where('user_id', $id)->value('id');
        }

        // Adjuntos del chat (disco privado): los que envió y los de sus conversaciones
        if (Schema::hasTable('messages') && Schema::hasColumn('messages', 'attachment_path')) {
            if (Schema::hasTable('conversations')) {
                foreach ([['doctor_id', $doctorId], ['clinic_id', $clinicId], ['patient_id', $patientId]] as [$col, $val]) {
                    if ($val && Schema::hasColumn('conversations', $col)) {
                        $convIds = $convIds->merge(DB::table('conversations')->where($col, $val)->pluck('id'));
                    }
                }
            }
            $q = DB::table('messages')->whereNotNull('attachment_path')->where(function ($w) use ($id, $convIds) {
                $w->where('sender_id', $id);
                if ($convIds->isNotEmpty()) {
                    $w->orWhereIn('conversation_id', $convIds->unique()->all());
                }
            });
            foreach ($q->pluck('attachment_path') as $p) {
                $add('private', $p);
            }
        }

        // Análisis de exámenes del usuario (disco privado)
        if (Schema::hasTable('exam_analyses') && Schema::hasColumn('exam_analyses', 'user_id') && Schema::hasColumn('exam_analyses', 'file_path')) {
            foreach (DB::table('exam_analyses')->where('user_id', $id)->whereNotNull('file_path')->pluck('file_path') as $p) {
                $add('private', $p);
            }
        }

        if ($doctorId) {
            $d = DB::table('doctors')->where('id', $doctorId)->first(['identity_card_path', 'professional_card_path']);
            $add($default, $d->identity_card_path ?? null);
            $add($default, $d->professional_card_path ?? null);
            $add((string) config('certificates.signature_disk', config('certificates.disk', 'private')), 'signatures/doctors/' . (int) $doctorId, true);
            $this->gallery($add, \App\Models\Doctor::class, (int) $doctorId);
            $this->publications($add, (int) $doctorId);
        }

        if ($clinicId) {
            $c = DB::table('clinics')->where('id', $clinicId)->first(['identity_card_path', 'reps_code_card_path']);
            $add($default, $c->identity_card_path ?? null);
            $add($default, $c->reps_code_card_path ?? null);
            $this->gallery($add, \App\Models\Clinic::class, (int) $clinicId);
        }

        return $files;
    }

    /** Borra los archivos de la lista; un fallo en uno no detiene a los demás. */
    public function purge(array $files, int $userId = 0): void
    {
        $ok = 0;
        $fail = 0;
        foreach ($files as $f) {
            try {
                $disk = Storage::disk($f['disk']);
                $f['dir'] ? $disk->deleteDirectory($f['path']) : $disk->delete($f['path']);
                $ok++;
            } catch (Throwable $e) {
                $fail++;
                Log::warning('account.erase.file_failed', ['user_id' => $userId, 'disk' => $f['disk'], 'error' => $e->getMessage()]);
            }
        }
        Log::info('account.erase.files', ['user_id' => $userId, 'borrados' => $ok, 'fallidos' => $fail]);
    }

    private function gallery(callable $add, string $type, int $id): void
    {
        if (! Schema::hasTable('gallery_images')) {
            return;
        }
        foreach (DB::table('gallery_images')->where('galleryable_type', $type)->where('galleryable_id', $id)->pluck('path') as $p) {
            $add('public', $p);
        }
    }

    /** Fotos y videos de las publicaciones del médico (viven en gallery_images). */
    private function publications(callable $add, int $doctorId): void
    {
        if (! Schema::hasTable('publications') || ! Schema::hasTable('gallery_images')) {
            return;
        }
        $ids = DB::table('publications')->where('doctor_id', $doctorId)->select('id');
        foreach (DB::table('gallery_images')->where('galleryable_type', \App\Models\Publication::class)->whereIn('galleryable_id', $ids)->pluck('path') as $p) {
            $add('public', $p);
        }
    }

    private function deleteLooseRows(?int $doctorId, ?int $clinicId): void
    {
        $rows = [];
        if ($doctorId) {
            $rows[] = ['gallery_images', fn ($q) => $q->where('galleryable_type', \App\Models\Publication::class)->whereIn('galleryable_id', fn ($s) => $s->from('publications')->select('id')->where('doctor_id', $doctorId)), 'galleryable_id'];
            $rows[] = ['publications', fn ($q) => $q->where('doctor_id', $doctorId), 'doctor_id'];
            $rows[] = ['gallery_images', fn ($q) => $q->where('galleryable_type', \App\Models\Doctor::class)->where('galleryable_id', $doctorId), 'galleryable_id'];
            $rows[] = ['doctor_educations', fn ($q) => $q->where('doctor_id', $doctorId), 'doctor_id'];
            $rows[] = ['doctor_insurance', fn ($q) => $q->where('doctor_id', $doctorId), 'doctor_id'];
        }
        if ($clinicId) {
            $rows[] = ['gallery_images', fn ($q) => $q->where('galleryable_type', \App\Models\Clinic::class)->where('galleryable_id', $clinicId), 'galleryable_id'];
            $rows[] = ['clinic_insurance', fn ($q) => $q->where('clinic_id', $clinicId), 'clinic_id'];
        }

        foreach ($rows as [$table, $scope, $col]) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $col)) {
                $scope(DB::table($table))->delete();
            }
        }
    }
}
