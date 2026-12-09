<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Services\Patients\PatientProfileReminderService;
use Illuminate\Http\Request;

/** Baja / reactivación de los recordatorios del perfil desde el enlace firmado del correo (sin iniciar sesión). */
class PatientProfileReminderPreferenceController extends Controller
{
    public function unsubscribe(Request $request, int $patient)
    {
        return $this->apply($request, $patient, true);
    }

    public function resubscribe(Request $request, int $patient)
    {
        return $this->apply($request, $patient, false);
    }

    private function apply(Request $request, int $patientId, bool $unsubscribe)
    {
        // Enlace alterado o con otra firma: mensaje amable, nunca un error crudo.
        if (!$request->hasValidSignature() || !Patient::whereKey($patientId)->exists()) {
            return response()->view('patient.profile.reminders-preference', ['state' => 'invalid']);
        }

        Patient::whereKey($patientId)->update(['profile_reminders_unsubscribed_at' => $unsubscribe ? now() : null]);

        return response()->view('patient.profile.reminders-preference', [
            'state'        => $unsubscribe ? 'unsubscribed' : 'resubscribed',
            'resubscribe'  => $unsubscribe ? PatientProfileReminderService::resubscribeUrl($patientId) : null,
        ]);
    }
}
