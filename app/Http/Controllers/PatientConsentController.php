<?php

namespace App\Http\Controllers;

use App\Models\PatientConsent;
use App\Services\Consents\ConsentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** «Mis consentimientos»: lo que el paciente ha aceptado y puede retirar. */
class PatientConsentController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $patient = $user?->patient;

        $consents = $patient
            ? PatientConsent::query()->with(['doctor.user', 'appointment'])
                ->where('patient_id', $patient->id)->orderByDesc('signed_at')->orderByDesc('id')->get()
            : collect();

        $history = ($user && Schema::hasTable('terms_acceptances'))
            ? DB::table('terms_acceptances')->where('user_id', $user->id)->orderByDesc('accepted_at')->orderByDesc('id')->limit(10)->get()
            : collect();

        return view('patient.consents.index', [
            'consents' => $consents,
            'history'  => $history,
            'user'     => $user,
        ]);
    }

    public function revoke(Request $request, PatientConsent $consent, ConsentService $service)
    {
        $patientId = (int) (Auth::user()?->patient?->id ?? 0);
        if ($patientId === 0 || (int) $consent->patient_id !== $patientId) {
            return redirect()->route('patient.consents.index')
                ->with('status', 'No encontramos esa autorización en tu cuenta.');
        }

        $service->revoke($consent);

        return redirect()->route('patient.consents.index')
            ->with('status', 'Listo, retiraste esa autorización. Guardamos la fecha en que la diste y en que la retiraste.');
    }
}
