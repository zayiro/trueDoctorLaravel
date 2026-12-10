<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Appointment;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;

class UserManagementController extends Controller
{
    /**
     * Muestra el directorio global de usuarios con filtros de búsqueda y rol.
     */
    public function index(Request $request)
    {
        // 1. Inicializar la consulta base excluyendo al administrador logueado por seguridad
        $query = User::where('id', '!=', Auth::id());

        // 2. Aplicar filtro por término de búsqueda (Nombre o Email)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // 3. Aplicar filtro estricto por Rol (doctor, clinic, patient, admin)
        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        // 4. Paginación optimizada de registros
        $users = $query->latest()->paginate(15)->withQueryString();

        // Porcentaje de comisión vigente de cada médico/clínica de la página (misma regla que se cobra: especial -> general)
        $users->getCollection()->load(['doctor.settings', 'clinic.settings']);
        $fmt = fn (float $v): string => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
        $rates = [];
        foreach ($users->getCollection() as $u) {
            $owner = $u->role === 'doctor' ? $u->doctor : ($u->role === 'clinic' ? $u->clinic : null);
            if (!$owner) {
                continue;
            }
            $s = $owner->settings;
            $rates[$u->id] = [
                'virtual'    => $fmt(\App\Services\Payments\CommissionRates::forOwner($owner, 'virtual')),
                'presential' => $fmt(\App\Services\Payments\CommissionRates::forOwner($owner, 'presential')),
                'special'    => (bool) ($s && (
                    ($s->special_virtual_commission !== null && $s->special_virtual_commission !== '')
                    || ($s->special_presential_commission !== null && $s->special_presential_commission !== '')
                )),
            ];
        }

        // Plan actual de cada médico/clínica y, si está en plan gratuito, el plan que se le puede regalar (PlanCourtesy)
        $courtesy = app(\App\Services\Plans\PlanCourtesy::class);
        $planNames = [];
        $courtesyOffers = [];
        foreach ($users->getCollection() as $u) {
            if (!in_array($u->role, ['doctor', 'clinic'], true)) {
                continue;
            }
            $planNames[$u->id] = $courtesy->currentPlanName($u);
            $check = $courtesy->check($u);
            if ($check['ok']) {
                $courtesyOffers[$u->id] = $check['plan'];
            }
        }

        // Cuentas cuyo plan actual es una cortesía (para ofrecer «Quitar cortesía»)
        $courtesyActive = app(\App\Services\Plans\PlanCourtesyRevoker::class)->activeAmong($users->getCollection());

        return view('administrator.users.index', compact('users', 'rates', 'planNames', 'courtesyOffers', 'courtesyActive'));
    }

    /**
     * Muestra los mensajes de contactenos.
     */
    public function contactMessages(Request $request)
    {
        //$contactMessages = ContactMessage::orderBy('id', 'asc')->paginate(15);
        $contactMessages = ContactMessage::orderBy('created_at', 'desc')->paginate(15);

        // Los mensajes que se muestran quedan como leídos (baja el contador del menú); se avisa cuáles eran nuevos.
        $newContactIds = $contactMessages->getCollection()->where('is_read', false)->pluck('id')->all();
        if ($newContactIds) {
            try {
                ContactMessage::whereIn('id', $newContactIds)->update(['is_read' => true]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('No se pudieron marcar como leídos los mensajes de contacto: ' . $e->getMessage());
            }
        }

        return view('administrator.contact.index', compact('contactMessages', 'newContactIds'));
    }

    /**
     * Activa o desactiva manualmente el acceso de un usuario al SaaS (Acción Urgente).
     */
    public function toggleStatus(User $user)
    {
        // Evitar que el administrador se bloquee a sí mismo
        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'No puedes alterar tu propio estado de cuenta.');
        }

        // El servicio cambia el perfil y, si es una clínica, también a sus médicos propios (con marca para revertir).
        $r = app(\App\Services\Accounts\AccountStatusService::class)->toggle($user);

        if ($r === null) {
            return redirect()->back()->with('error', 'Esta cuenta no tiene un perfil que activar o desactivar.');
        }

        $msg = "La cuenta de {$user->name} ha sido " . ($r['active'] ? 'activada' : 'desactivada') . ' correctamente.';

        if ($r['cascaded'] > 0) {
            $msg .= $r['active']
                ? " Se reactivaron {$r['cascaded']} médico(s) propio(s) de la clínica."
                : " También se desactivaron {$r['cascaded']} médico(s) propio(s) de la clínica.";
        }

        if (!$r['active'] && $r['upcoming'] > 0) {
            $msg .= " Ojo: tiene {$r['upcoming']} cita(s) futura(s) activa(s) ({$r['upcoming_paid']} pagada(s) en línea) que NO se cancelaron; coordínalas con los pacientes.";
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Dispara manualmente un correo de restablecimiento de contraseña para soporte técnico.
     */
    public function sendResetLink(User $user)
    {
        $status = Password::broker()->sendResetLink(['email' => $user->email]);

        if ($status === Password::RESET_LINK_SENT) {
            return redirect()->back()->with('success', 'Enlace de restauración enviado al correo del usuario.');
        }

        return redirect()->back()->with('error', 'No se pudo procesar el envío del correo en este momento.');
    }

    /**
     * Muestra el formulario para crear un nuevo administrador.
     */
    public function createAdmin()
    {
        return view('administrator.users.create-admin');
    }

    /**
     * Guarda el nuevo administrador con el rol 'admin' predefinido.
     */
    public function storeAdmin(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users,email',
        ]);

        $user = User::create([
            'name'              => $request->name,
            'email'             => $request->email,
            'password'          => \App\Support\PasswordSetup::randomFor($request->email),
            'role'              => 'admin', // Forzado a nivel de backend por seguridad
            'email_verified_at' => now(),   // Autoverificado al ser cuenta del staff
        ]);

        // ESTO ES LO QUE LE ASIGNA EL ROL EN SPATIE:
        $role = Role::firstOrCreate(['name' => 'admin']);        
        $user->assignRole($role);

        return redirect()->route('administrator.users.index')
            ->with('success', 'Nuevo administrador creado correctamente. Le enviamos un correo para que cree su contraseña.');
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'No puedes eliminarte a ti mismo.');
        }

        // Pacientes con historia clínica, certificados o documentos: no se eliminan desde aquí (se desactivan).
        if ($user->role === 'patient' && ($why = app(\App\Services\Accounts\PatientErasure::class)->blockedBy($user)) !== null) {
            return back()->with('error', app(\App\Services\Accounts\PatientErasure::class)->blockedMessage($user, $why));
        }

        // Médicos, clínicas y pacientes con historial (citas, certificados, documentos): no se eliminan, se desactivan.
        if (in_array($user->role, ['doctor', 'clinic', 'patient'], true) && ($blockers = app(\App\Services\Accounts\AccountDeletionGuard::class)->blockers($user)) !== []) {
            return back()->with('error', $user->name . ' no se puede eliminar porque tiene: ' . implode(', ', $blockers) . '. Desactívalo en lugar de eliminarlo.');
        }

        try {
            DB::transaction(function () use ($user) {
                match ($user->role) {
                    'patient' => $this->deletePatient($user),
                    'doctor'  => $this->deleteDoctor($user),
                    'clinic'  => $this->deleteClinic($user),
                    default   => null,
                };

                $user->delete();
            });

            return back()->with('success', 'Usuario eliminado correctamente del sistema.');

        } catch (\Throwable $e) {
            \Log::error('Error eliminando usuario: ' . $e->getMessage());
            return back()->with('error', 'Ocurrió un error al eliminar el usuario.');
        }
    }
    private function deletePatient(User $user): void
    {
        $patient = $user->patient;
        if (!$patient) return;

        // Las citas se conservan (pagos, liquidaciones y registro del médico) pero a nombre del paciente anónimo y sin notas.
        // Si el paciente tiene historia clínica, certificados o documentos, destroy() ya lo rechazó antes de llegar aquí.
        app(\App\Services\Accounts\PatientErasure::class)->anonymizeAppointments($user, $patient);

        // CASCADE automático al borrar patient:
        // patient_allergies, patient_family_histories, patient_histories, patient_history_attachments,
        // patient_medications, patient_surgeries, affected_appointments, reviews, exam_analyses
        $patient->delete();
    }

    private function deleteDoctor(User $user): void
    {
        $doctor = $user->doctor;
        if (!$doctor) return;

        // Si el médico tiene citas, certificados o documentos, destroy() ya lo rechazó (AccountDeletionGuard): aquí solo llegan médicos sin historial.

        DB::table('signed_documents')->where('doctor_id', $doctor->id)->delete();
        DB::table('patient_consents')->where('doctor_id', $doctor->id)->delete();

        // CASCADE automático al borrar doctor:
        // addresses, campaigns, clinic_doctor, doctor_settings, doctor_specialty,
        // medical_expertises, patient_histories, schedules, subscriptions,
        // unavailabilities, affected_appointments, service_specialty
        $doctor->delete();
    }

    private function deleteClinic(User $user): void
    {
        $clinic = $user->clinic;
        if (!$clinic) return;

        // appointments.clinic_id es SET NULL, no necesita manejo manual
        // CASCADE automático al borrar clinic:
        // addresses, clinic_doctor, clinic_settings, clinic_specialty, schedules
        $clinic->delete();
    }

    /**
     * Elimina un mensaje de contacto específico.
     *
     * @param int $id
     * @return RedirectResponse
     */
    public function destroyContact(int $id): RedirectResponse
    {
        try {
            // 1. Buscar el mensaje de contacto. Si no existe, lanza un error 404 de inmediato.
            $contactRecord = ContactMessage::findOrFail($id);

            // 2. Ejecutar la eliminación en la base de datos
            $contactRecord->delete();

            // 3. Redireccionar con un mensaje de éxito para las alertas Flash de Laravel
            return redirect()->back()->with('success', 'El mensaje de contacto ha sido eliminado con éxito.');

        } catch (\Exception $e) {
            // En caso de un fallo inesperado, regresa con un mensaje de error
            return redirect()->back()->with('error', 'No se pudo eliminar el mensaje. Inténtalo de nuevo.');
        }
    }
}
