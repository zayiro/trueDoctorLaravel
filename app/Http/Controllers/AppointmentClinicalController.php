<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\PatientHistory;
use App\Models\PatientHistoryNote;
use App\Models\PatientMedication;
use App\Models\Cie10Code;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AppointmentClinicalController extends Controller
{
    /**
     * Valida que el usuario autenticado sea el médico que atendió exactamente esta cita.
     */
    private function authorizeDoctorOwnership(Appointment $appointment): void
    {
        $user = Auth::user();

        if ($user->role !== 'doctor' || !$user->doctor || $appointment->doctor_id !== $user->doctor->id) {
            abort(403, 'Solo el especialista médico asignado a esta cita puede gestionar su historia clínica.');
        }

        if (!$appointment->canAccessClinicalRecord()) {
            abort(403, 'La historia clínica solo se habilita a partir de la hora de inicio de la cita.');
        }
    }

    /**
     * Endpoint JSON (Fetch) para el popup centrado en "Mis Citas" (Paciente y Doctor).
     */
    public function fetchNotes(Appointment $appointment): JsonResponse
    {
        $user = Auth::user();
        $isDoctorOwner = $user->role === 'doctor' && $user->doctor?->id === $appointment->doctor_id;
        $isPatientOwner = $user->patient?->id === $appointment->patient_id;

        if (!$isDoctorOwner && !$isPatientOwner) {
            return response()->json(['message' => 'No autorizado para consultar estas notas clínicas.'], 403);
        }

        $history = PatientHistory::with(['notes.doctor.user', 'doctor.user'])
            ->where('appointment_id', $appointment->id)
            ->first();

        // Si no existe historia o el paciente intenta ver un borrador aún sin firmar
        if (!$history || ($isPatientOwner && !$history->isClosed())) {
            return response()->json([
                'has_history' => false,
                'message' => 'Aún no hay notas médicas firmadas disponibles para esta consulta.',
            ]);
        }

        return response()->json([
            'has_history' => true,
            'reference'   => $appointment->reference,
            'date'        => $appointment->starts_at->format('d/m/Y g:i A'),
            'doctor_name' => $history->doctor?->user?->name ?? 'Profesional Médico',
            'status'      => $history->status,
            'cie10_code'  => $history->cie10_code,
            'soap'        => [
                'subjective' => $history->soap_subjective,
                'objective'  => $history->soap_objective,
                'assessment' => $history->soap_assessment,
                'plan'       => $history->soap_plan,
            ],
            'notes' => $history->notes->map(fn ($note) => [
                'id'         => $note->id,
                'content'    => $note->content,
                'note_type'  => $note->note_type,
                'created_at' => $note->created_at->format('d/m/Y g:i A'),
                'doctor'     => $note->doctor?->user?->name ?? 'Profesional Médico',
            ]),
        ]);
    }

    /**
     * Muestra la vista dedicada de historia clínica de la cita (SOAP o Notas Extemporáneas).
     */
    public function show(Appointment $appointment): View
    {
        $this->authorizeDoctorOwnership($appointment);

        $appointment->load([
            'patient.user',
            'patient.allergies',
            'patient.medications',
            'patient.surgeries',
            'patient.familyHistories',
            'patient.attachments',
            'service',
        ]);

        // Buscamos si ya existe una historia para esta cita (ej. iniciada en room.blade.php)
        $history = PatientHistory::with('notes.doctor.user')
            ->where('appointment_id', $appointment->id)
            ->first();

        // Si la historia aún no existe y se puede escribir, la inicializamos en borrador
        if (!$history && $appointment->isHistoryOpen()) {
            $history = PatientHistory::create([
                'patient_id'     => $appointment->patient_id,
                'doctor_id'      => $appointment->doctor_id,
                'appointment_id' => $appointment->id,
                'entry_type'     => 'consultation',
                'status'         => 'draft',
            ]);
        }

        $isHistoryOpen = $appointment->isHistoryOpen();
        $pastDeadline = $appointment->isPastSoapDeadline();
        $notesCount = $history ? $history->notes->count() : 0;
        $maxNotes = PatientHistoryNote::MAX_NOTES_PER_HISTORY;

        return view('partner.appointments.clinical-record', compact(
            'appointment',
            'history',
            'isHistoryOpen',
            'pastDeadline',
            'notesCount',
            'maxNotes'
        ));
    }

        /**
     * Guarda borrador o firma definitivamente la historia mientras no esté firmada (si se firma pasadas las 3 horas, queda marcada como firmada fuera de la ventana).
     * Soporta tanto formularios tradicionales como peticiones AJAX (fetch) desde room.blade.php.
     */
    public function storeSoap(Request $request, Appointment $appointment): RedirectResponse|JsonResponse
    {
        $this->authorizeDoctorOwnership($appointment);

        if (!$appointment->isHistoryOpen()) {
            $errorMsg = 'La historia clínica ya fue firmada y no puede modificarse. Para agregar información usa una nota aclaratoria.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $errorMsg], 422)
                : back()->with('error', $errorMsg);
        }

        $validated = $request->validate([
            'entry_type'      => ['required', 'in:consultation,follow_up,emergency,note'],
            'cie10_code'      => ['nullable', 'string', 'max:255'],
            ...\App\Support\ClinicalNotes\ClinicalNoteFormats::rules(\App\Support\ClinicalNotes\ClinicalNoteFormats::keyFrom($request->input('note_format')), $request->input('action') === 'sign'),
            'ai_assisted'     => ['nullable', 'boolean'],
            'ai_mode'         => ['nullable', 'in:consultation,dictation'],
            'ai_language'     => ['nullable', 'in:es,en'],
            'action'          => ['required', 'in:draft,sign'],
        ]);

        $newStatus = $validated['action'] === 'sign' ? 'signed' : 'draft';

        $history = PatientHistory::updateOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'patient_id'      => $appointment->patient_id,
                'doctor_id'       => $appointment->doctor_id,
                'entry_type'      => $validated['entry_type'],
                'cie10_code'      => $validated['cie10_code'] ?? null,
                ...\App\Support\ClinicalNotes\ClinicalNoteFormats::prepare($validated),
                'ai_assisted'     => (bool) ($validated['ai_assisted'] ?? false),
                'ai_mode'         => ($validated['ai_assisted'] ?? false) ? ($validated['ai_mode'] ?? null) : null,
                'ai_language'     => ($validated['ai_assisted'] ?? false) ? ($validated['ai_language'] ?? null) : null,
                'status'          => $newStatus,
                'signed_at'       => $newStatus === 'signed' ? now() : null,
                'signed_outside_window' => $newStatus === 'signed' && $appointment->isPastSoapDeadline(),
            ]
        );

        $message = $newStatus === 'signed'
            ? ($history->signed_outside_window
                ? 'Historia clínica firmada y cerrada. Quedó registrada como firmada fuera de la ventana de 3 horas.'
                : 'Historia clínica firmada y cerrada oficialmente.')
            : 'Borrador guardado correctamente. Puedes completarlo y firmarlo cuando quieras; si firmas pasadas las 3 horas quedará marcada como firmada fuera de la ventana.';

        // Aviso suave (no bloquea): el código CIE-10 escrito o sugerido por la IA debe existir en el catálogo vigente.
        if (filled($history->cie10_code) && ! \App\Support\ClinicalNotes\Cie10Resolver::resolve($history->cie10_code)) {
            $message .= ' Aviso: el código CIE-10 «' . $history->cie10_code . '» no está en el catálogo vigente; revísalo.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'status'  => $history->status,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Formula un medicamento al paciente desde la cita. Queda marcado con el médico y la cita.
     * Única puerta para que un médico registre medicamentos (la ficha del paciente ya no escribe).
     */
    public function storeMedication(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeDoctorOwnership($appointment);

        $validated = $request->validate([
            'med_name'      => ['required', 'string', 'max:150'],
            'med_dosage'    => ['nullable', 'string', 'max:100'],
            'med_frequency' => ['nullable', 'string', 'max:100'],
            'med_notes'     => ['nullable', 'string', 'max:500'],
        ], [
            'med_name.required' => 'Escribe el nombre del medicamento.',
        ]);

        $clean = static function (?string $value): ?string {
            $value = trim(strip_tags((string) $value));

            return $value === '' ? null : $value;
        };

        $name = $clean($validated['med_name']);
        if ($name === null) {
            return back()->withInput()->with('error', 'Escribe el nombre del medicamento.');
        }

        $identity = [
            'patient_id'     => $appointment->patient_id,
            'appointment_id' => $appointment->id,
            'doctor_id'      => $appointment->doctor_id,
            'name'           => $name,
            'dosage'         => $clean($validated['med_dosage'] ?? null),
            'frequency'      => $clean($validated['med_frequency'] ?? null),
        ];

        // Un doble clic no duplica la fórmula.
        if (PatientMedication::where($identity)->exists()) {
            return back()->with('success', 'Ese medicamento ya estaba formulado en esta cita.');
        }

        PatientMedication::create($identity + [
            'notes'  => $clean($validated['med_notes'] ?? null),
            'active' => true,
        ]);

        return back()->with('success', 'Medicamento formulado y registrado en la historia del paciente.');
    }

    /**
     * Agrega una nota extemporánea o aclaratoria individual (máximo 3 por cita).
     */
    public function storeExtemporaneousNote(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeDoctorOwnership($appointment);

        $history = PatientHistory::where('appointment_id', $appointment->id)->first();

        // Las notas aclaratorias se agregan solo a una historia ya firmada. Si no está firmada, se escribe y se firma la historia (aunque sea tarde).
        if (!$history?->isClosed()) {
            return back()->with('error', 'Primero firma la historia clínica de la cita. Las notas aclaratorias se agregan solo a una historia ya firmada.');
        }

        $validated = $request->validate([
            'content' => ['required', 'string', 'min:5', 'max:4000'],
        ]);

        DB::transaction(function () use ($appointment, $history, $validated) {
            // Verificamos el límite estricto de 3 notas individuales
            if ($history->notes()->count() >= PatientHistoryNote::MAX_NOTES_PER_HISTORY) {
                abort(422, 'Has alcanzado el límite máximo de 3 notas extemporáneas para esta cita.');
            }

            PatientHistoryNote::create([
                'patient_history_id' => $history->id,
                'doctor_id'          => $appointment->doctor_id,
                'content'            => trim($validated['content']),
                'note_type'          => 'amendment',
            ]);

            // Ahora cuenta con notas aclaratorias
            if ($history->status === 'signed') {
                $history->update(['status' => 'amended']);
            }
        });

        return back()->with('success', 'Nota extra registrada correctamente en la historia clínica de la cita.');
    }

        /**
     * Busca códigos y descripciones CIE-10 para el componente autocompletable.
     */
    public function searchCie10(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        // Exigimos al menos 2 caracteres para no sobrecargar la base de datos
        if (mb_strlen($query) < 2) {
            return response()->json([]);
        }

        // Un código escrito sin punto (J029) también encuentra J02.9.
        $dotted = \App\Services\Cie10\Cie10Format::normalize($query);

        $results = Cie10Code::where('is_active', true)
            ->where(function ($q) use ($query, $dotted) {
                $q->where('code', 'LIKE', "{$query}%")
                  ->orWhere('code', 'LIKE', ($dotted ?? $query) . '%')
                  ->orWhere('description', 'LIKE', "%{$query}%");
            })
            ->orderByRaw('CASE WHEN code = ? OR code = ? THEN 0 WHEN code LIKE ? THEN 1 ELSE 2 END', [$query, $dotted ?? $query, "{$query}%"])
            ->orderBy('code', 'asc')
            ->limit(15)
            ->get(['id', 'code', 'description'])
            ->map(fn ($item) => [
                'id'          => $item->id,
                'code'        => $item->code,
                'description' => $item->description,
                'full_label'  => "{$item->code} - {$item->description}",
            ]);

        return response()->json($results);
    }
}
