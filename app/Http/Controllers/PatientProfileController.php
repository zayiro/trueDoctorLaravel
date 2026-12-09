<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PatientSectionDeclaration;
use App\Services\Patients\PatientProfileScore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/** «No tengo ninguna» en una sección clínica (y deshacerlo). El cálculo vive en PatientProfileScore. */
class PatientProfileController extends Controller
{
    public function declare(string $section): RedirectResponse
    {
        $patient = $this->patientOrFail();
        abort_unless(PatientProfileScore::declarable($section), 404);

        PatientSectionDeclaration::updateOrCreate(
            ['patient_id' => $patient->id, 'section' => $section],
            ['declared_at' => now()]
        );
        PatientProfileScore::flush((int) $patient->id);

        return back()->with('success', 'Listo, lo dejamos registrado. Puedes agregar datos cuando quieras.');
    }

    public function undeclare(string $section): RedirectResponse
    {
        $patient = $this->patientOrFail();
        abort_unless(PatientProfileScore::declarable($section), 404);

        PatientSectionDeclaration::where('patient_id', $patient->id)->where('section', $section)->delete();
        PatientProfileScore::flush((int) $patient->id);

        return back()->with('success', 'Deshecho. Esa sección volvió a quedar pendiente.');
    }

    private function patientOrFail()
    {
        $patient = Auth::user()?->patient;
        abort_unless($patient, 404, 'No se encontró un perfil de paciente asociado a tu cuenta.');

        return $patient;
    }
}
