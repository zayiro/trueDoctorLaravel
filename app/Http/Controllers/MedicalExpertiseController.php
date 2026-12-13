<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\MedicalExpertise;
use App\Support\ExpertiseText;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * «Enfermedades que atiendo» del médico (panel). Lo que escribe aquí se publica en su ficha pública
 * (/partner-profile/{slug}) como texto visible y como `knowsAbout` en los datos estructurados de Google.
 */
class MedicalExpertiseController extends Controller
{
    /** Médico dueño de la sesión (la ruta ya exige rol médico; esto es el seguro por si cambia). */
    private function doctor(): Doctor
    {
        $doctor = auth()->user()?->doctor;
        abort_unless($doctor, 403);

        return $doctor;
    }

    /** Un médico solo toca lo suyo. */
    private function authorizeOwn(MedicalExpertise $expertise, Doctor $doctor): void
    {
        abort_unless((int) $expertise->doctor_id === (int) $doctor->id, 403);
    }

    private function publicUrl(Doctor $doctor): ?string
    {
        return $doctor->slug ? route('partner.profile.show', ['slug' => $doctor->slug]) : null;
    }

    /** Limpia lo escrito ANTES de validar (así «   » cuenta como vacío y los síntomas quedan sin repetidos). */
    private function validated(Request $request, Doctor $doctor, ?MedicalExpertise $current = null): array
    {
        $request->merge([
            'disease_name'      => ExpertiseText::name($request->input('disease_name')),
            'symptoms_keywords' => ExpertiseText::normalize($request->input('symptoms_keywords')),
        ]);

        return $request->validate([
            'disease_name' => [
                'required', 'string', 'max:255',
                Rule::unique('medical_expertises', 'disease_name')->where('doctor_id', $doctor->id)->ignore($current?->id),
            ],
            'symptoms_keywords' => ['required', 'string'],
        ], [
            'disease_name.required'      => 'Escribe el nombre de la enfermedad o dolencia.',
            'disease_name.max'           => 'El nombre es muy largo (máximo 255 caracteres).',
            'disease_name.unique'        => 'Ya tienes registrada esa enfermedad. Edítala para agregarle más síntomas.',
            'symptoms_keywords.required' => 'Agrega al menos un síntoma con el que lleguen tus pacientes.',
        ]);
    }

    public function index()
    {
        $doctor     = $this->doctor();
        $expertises = $doctor->expertises()->orderBy('id')->get();
        $publicUrl  = $this->publicUrl($doctor);

        return view('partner.expertises.index', compact('expertises', 'publicUrl'));
    }

    public function store(Request $request)
    {
        $doctor = $this->doctor();
        $data   = $this->validated($request, $doctor);

        $doctor->expertises()->create($data);

        return redirect()->route('partner.expertises.index')
            ->with('success', 'Listo: agregaste «' . $data['disease_name'] . '». Ya aparece en tu perfil público.');
    }

    public function edit(MedicalExpertise $expertise)
    {
        $doctor = $this->doctor();
        $this->authorizeOwn($expertise, $doctor);

        return view('partner.expertises.edit', compact('expertise'));
    }

    public function update(Request $request, MedicalExpertise $expertise)
    {
        $doctor = $this->doctor();
        $this->authorizeOwn($expertise, $doctor);

        $expertise->update($this->validated($request, $doctor, $expertise));

        return redirect()->route('partner.expertises.index')
            ->with('success', 'Cambios guardados en «' . $expertise->disease_name . '».');
    }

    public function destroy(MedicalExpertise $expertise)
    {
        $doctor = $this->doctor();
        $this->authorizeOwn($expertise, $doctor);

        $name = $expertise->disease_name;
        $expertise->delete();

        return redirect()->route('partner.expertises.index')
            ->with('success', 'Quitaste «' . $name . '» de tu perfil.');
    }
}
