<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\PatientAllergy;
use App\Models\PatientFamilyHistory;
use App\Models\PatientHistory;
use App\Models\PatientSurgery;
use App\Jobs\ProcessConsultationAudio;
use App\Notifications\ConsultationAudioUploadFailedNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class PartnerPatientController extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware
{
    /** scribe-fase0: frenos propios del escriba (el audio es lo que más cuesta). Por usuario autenticado. */
    public static function middleware(): array
    {
        return [
            new \Illuminate\Routing\Controllers\Middleware('throttle:10,1', only: ['uploadConsultationAudio']),
            new \Illuminate\Routing\Controllers\Middleware('throttle:120,1', only: ['consultationAudioStatus']),
        ];
    }

    /**
     * 🔒 Helper centralizado para obtener el perfil del médico autenticado.
     * Evita la duplicación de consultas en cada método.
     */
    private function getAuthenticatedDoctor(): Doctor
    {
        $user = Auth::user();
        return $user->doctor ?? abort(403, 'Perfil de médico no encontrado o no configurado.');
    }

    /** Estados de cita que NO dan derecho a abrir la ficha del paciente. */
    private const BLOCKED_STATUSES = ['cancelled', 'canceled', 'expired', 'no_show', 'rejected'];

    /**
     * 🔒 Valida que el médico tenga una relación con el paciente a través de una cita válida
     * (no cancelada ni expirada) y que el paciente esté activo. Previene IDOR y deja rastro del acceso.
     */
    private function ensurePatientRelation(Patient $patient, int $doctorId): void
    {
        $hasRelation = $patient->appointments()
            ->where('doctor_id', $doctorId)
            ->whereNotIn('status', self::BLOCKED_STATUSES)
            ->exists();

        if (!$hasRelation) {
            \App\Services\Patients\PatientAccessLog::record($patient->id, 'denegado', $doctorId);
            abort(403, 'No tienes permiso para acceder o modificar la información de este paciente.');
        }

        if (!$patient->active) {
            $msg = 'Este paciente está desactivado y su ficha no está disponible.';
            if (request()->expectsJson() || request()->ajax()) {
                throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json(['success' => false, 'message' => $msg], 403));
            }
            throw new \Illuminate\Http\Exceptions\HttpResponseException(redirect()->route('partner.patients.index')->with('error', $msg));
        }

        \App\Services\Patients\PatientAccessLog::record($patient->id, null, $doctorId);
    }

    /**
     * Directorio del médico: solo pacientes ATENDIDOS (con al menos una cita completada con él, por Zoom o presencial).
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user && $user->role === 'clinic' && !$user->doctor) {
            return redirect()->route('partner.clinic.patients.index');
        }

        $doctor = $this->getAuthenticatedDoctor();
        $plan = $doctor->settings?->plan;
        $canSearch = (bool) ($plan?->can_search_patients);
        $cap = (int) ($plan?->max_patients_list ?? 15);
        $term = trim((string) $request->input('query')) ?: null;

        $patients = app(\App\Services\Patients\PatientDirectory::class)
            ->paginate(['doctor_id' => $doctor->id], $canSearch, $cap, $term)
            ->withQueryString();

        return view('partner.patients.index', [
            'patients'   => $patients,
            'plan'       => $plan,
            'isClinic'   => false,
            'searchTerm' => $term,
            'searching'  => $canSearch && $term !== null && mb_strlen($term) >= \App\Services\Patients\PatientDirectory::SEARCH_MIN_LENGTH,
            'cap'        => $cap,
        ]);
    }

    /**
     * Muestra la ficha completa del paciente.
     */
    public function show(int $patientId, ?string $reference = null)
    {
        $doctor = $this->getAuthenticatedDoctor();
        $plan = $doctor->settings?->plan;

        $patient = Patient::with([
            'user',
            'familyHistories',
            'city',
            'department',
            'appointments' => function ($query) use ($doctor) {
                $query->where('doctor_id', $doctor->id)
                      ->whereDate('date', '>=', Carbon::today())
                      ->orderBy('date', 'asc')
                      ->orderBy('start_time', 'asc');
            },
            'appointments.service'
        ])->findOrFail($patientId);

        $this->ensurePatientRelation($patient, $doctor->id);

        $appointmentId = null;
        $allowed = false;

        if ($reference) {
            $appointment = Appointment::where('reference', $reference)->first();
            if ($appointment) {
                $appointmentId = $appointment->id;
                $allowed = $this->canEditNotes($appointment);
            }
        }

        return view('partner.patients.show', compact('patient', 'doctor', 'plan', 'appointmentId', 'reference', 'allowed'));
    }

    /**
     * Determina si una cita permite edición de notas (hasta 48h después).
     */
    private function canEditNotes(Appointment $appointment): bool
    {
        if ($appointment->date->isFuture()) {
            return false;
        }
        return now()->diffInHours($appointment->date) <= 48;
    }

    /**
     * Procesa la subida de audio para el asistente de consulta con IA.
     */
    public function uploadConsultationAudio(Request $request, int $patientId): JsonResponse
    {
        $doctor = $this->getAuthenticatedDoctor();
        $patient = Patient::findOrFail($patientId);
        
        $this->ensurePatientRelation($patient, $doctor->id);

        $plan = $doctor->settings?->plan;
        $scribeAppointment = \App\Models\Appointment::where('id', (int) $request->input('appointment_id'))->where('doctor_id', $doctor->id)->where('patient_id', $patient->id)->first();
        if (! $scribeAppointment) {
            return response()->json(['message' => 'No encontramos la cita de esta consulta. Recarga la sala e intenta de nuevo.'], 422);
        }
        // Subir un audio ya grabado nunca se rechaza por el tope mensual: el tope solo impide EMPEZAR otra grabación.
        $scribeReason = app(\App\Services\Plans\AiScribeAccess::class)->decide($doctor, $scribeAppointment, false);
        if ($scribeReason !== \App\Services\Plans\AiScribeAccess::OK) {
            return response()->json(['message' => \App\Services\Plans\AiScribeAccess::message($scribeReason), 'reason' => $scribeReason], 403);
        }

        // scribe-consentimiento: sin la confirmación del médico (el paciente aceptó la grabación) no se procesa el audio
        $scribeOptions = \App\Services\AI\ScribeOptions::make($request->input('language'), $request->input('mode'), $patient->country_code);
        if (! app(\App\Services\Consents\ConsentService::class)->has($patient, \App\Services\Consents\ConsentService::RECORDING_AI, $scribeAppointment?->id, $scribeOptions->mode === 'dictation' ? 'dictation' : 'consultation')) {
            return response()->json([
                'message'          => $scribeOptions->mode === 'dictation' ? 'Falta confirmar el dictado con IA.' : 'Falta confirmar que el paciente aceptó la grabación de la consulta.',
                'consent_required' => true,
            ], 409);
        }

        $validated = $request->validate([
            'audio' => ['required', 'file', 'mimes:webm,weba,ogg,oga,mp3,wav,m4a,mp4', 'max:51200'], // 50MB
        ]);

        $jobToken = (string) Str::uuid();
        $tmpDisk = \App\Services\AI\ScribeAudioStorage::DISK;
        $extension = $request->file('audio')->extension();
        $tmpPath = \App\Services\AI\ScribeAudioStorage::pathFor($jobToken, $extension);

        $request->file('audio')->storeAs(dirname($tmpPath), basename($tmpPath), $tmpDisk);

        Cache::put("ai_scribe:{$jobToken}", ['status' => 'queued', 'doctor_id' => $doctor->id, 'patient_id' => $patient->id], now()->addMinutes(15));

        ProcessConsultationAudio::dispatch(
            jobToken: $jobToken,
            tmpDisk: $tmpDisk,
            tmpPath: $tmpPath,
            mimeType: $request->file('audio')->getMimeType(),
            doctorId: $doctor->id,
            patientId: $patient->id,
            noteFormat: \App\Support\ClinicalNotes\ClinicalNoteFormats::keyFrom($request->input('note_format')),
            language: $scribeOptions->language,
            mode: $scribeOptions->mode,
            countryCode: $scribeOptions->countryCode,
            appointmentId: $scribeAppointment?->id,
        );

        return response()->json(['job_token' => $jobToken]);
    }

    /**
     * El médico confirma que el paciente aceptó (de palabra) la grabación de esta consulta. scribe-consentimiento
     */
    public function confirmRecordingConsent(Request $request, int $patientId): JsonResponse
    {
        $doctor = $this->getAuthenticatedDoctor();
        $patient = Patient::findOrFail($patientId);

        $this->ensurePatientRelation($patient, $doctor->id);

        $appointment = \App\Models\Appointment::where('id', (int) $request->input('appointment_id'))
            ->where('doctor_id', $doctor->id)->where('patient_id', $patient->id)->first();
        if (! $appointment) {
            return response()->json(['message' => 'No encontramos esa cita.'], 422);
        }
        $scribeReason = app(\App\Services\Plans\AiScribeAccess::class)->decide($doctor, $appointment);
        if ($scribeReason !== \App\Services\Plans\AiScribeAccess::OK) {
            return response()->json(['message' => \App\Services\Plans\AiScribeAccess::message($scribeReason), 'reason' => $scribeReason], 403);
        }
        if (! $request->boolean('confirm')) {
            return response()->json(['message' => 'Falta tu confirmación.'], 422);
        }

        app(\App\Services\Consents\ConsentService::class)->record($patient, \App\Services\Consents\ConsentService::RECORDING_AI, [
            'doctor_id'      => $doctor->id,
            'appointment_id' => $appointment->id,
            'granted_by'     => \App\Services\Consents\ConsentService::GRANTED_DOCTOR,
            'scope'          => \App\Services\AI\ScribeOptions::make(null, $request->input('mode'), null)->mode,
        ]);

        return response()->json(['ok' => true]);
    }

    /**
     * Consulta el estado del procesamiento del audio.
     */
    public function consultationAudioStatus(string $jobToken): JsonResponse
    {
        $doctor = $this->getAuthenticatedDoctor();
        $result = Cache::get("ai_scribe:{$jobToken}");
        
        if (!$result || (int) ($result['doctor_id'] ?? 0) !== (int) $doctor->id) {
            return response()->json(['status' => 'not_found'], 404);
        }
        
        unset($result['doctor_id'], $result['patient_id']);

        return response()->json($result);
    }

    /**
     * Notifica al médico sobre un fallo en el procesamiento del audio.
     */
    public function notifyPendingAudio(Request $request, int $patientId): JsonResponse
    {
        $doctor = $this->getAuthenticatedDoctor();
        $patient = Patient::findOrFail($patientId);
        
        $this->ensurePatientRelation($patient, $doctor->id);

        $validated = $request->validate([
            'appointment_id' => ['nullable', Rule::exists('appointments', 'id')->where('doctor_id', $doctor->id)->where('patient_id', $patient->id)],
        ]);

        Auth::user()->notify(
            new ConsultationAudioUploadFailedNotification($patient, $validated['appointment_id'] ?? null)
        );

        return response()->json(['ok' => true]);
    }

    /**
     * Actualiza las condiciones permanentes del paciente (AJAX).
     */
    public function updateCondition(Request $request, Patient $patient): JsonResponse
    {
        $doctor = $this->getAuthenticatedDoctor();
        $this->ensurePatientRelation($patient, $doctor->id);

        $validated = $request->validate([
            'permanent_conditions' => 'nullable|string|max:1000',
        ]);

        try {
            $patient->update(['permanent_conditions' => $validated['permanent_conditions']]);
            
            return response()->json([
                'success' => true,
                'message' => 'Condición permanente actualizada con éxito.',
                'permanent_conditions' => $patient->permanent_conditions
            ]);
        } catch (Throwable $e) {
            Log::error("Error al actualizar condiciones del paciente {$patient->id}", ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Ocurrió un error al guardar los datos.'], 500);
        }
    }

    /**
     * Registra una nueva alergia (AJAX).
     */
    public function storeAllergy(Request $request, Patient $patient): JsonResponse
    {
        $doctor = $this->getAuthenticatedDoctor();
        $this->ensurePatientRelation($patient, $doctor->id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => ['required', Rule::in(['drug', 'food', 'environment', 'other'])],
            'severity' => ['required', Rule::in(['mild', 'moderate', 'severe'])],
            'reaction' => 'nullable|string|max:1000',
        ]);

        try {
            $allergy = PatientAllergy::create([
                'patient_id' => $patient->id,
                'name' => $validated['name'],
                'type' => $validated['type'],
                'severity' => $validated['severity'],
                'reaction' => $validated['reaction'],
            ]);

            return response()->json(['success' => true, 'message' => 'Alergia agregada correctamente.', 'allergy' => $allergy]);
        } catch (Throwable $e) {
            Log::error("Error al registrar alergia para paciente {$patient->id}", ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'No se pudo registrar la alergia.'], 500);
        }
    }

    /**
     * Registra una cirugía previa (AJAX).
     */
    public function storeSurgery(Request $request, Patient $patient): JsonResponse
    {
        $doctor = $this->getAuthenticatedDoctor();
        $this->ensurePatientRelation($patient, $doctor->id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'year' => ['nullable', 'integer', 'digits:4', 'between:1900,' . date('Y')],
            'observations' => 'nullable|string|max:1000',
            'anesthesia_complications' => 'required|boolean',
            'anesthesia_details' => 'nullable|required_if:anesthesia_complications,1|string|max:1000',
        ]);

        try {
            $surgery = PatientSurgery::create([
                'patient_id' => $patient->id,
                'name' => $validated['name'],
                'year' => $validated['year'],
                'observations' => $validated['observations'],
                'anesthesia_complications' => $validated['anesthesia_complications'],
                'anesthesia_details' => $validated['anesthesia_complications'] ? $validated['anesthesia_details'] : null,
            ]);

            return response()->json(['success' => true, 'message' => 'Cirugía registrada con éxito.', 'surgery' => $surgery]);
        } catch (Throwable $e) {
            Log::error("Error al registrar cirugía para paciente {$patient->id}", ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'No se pudo registrar la cirugía.'], 500);
        }
    }

    /**
     * Registra un antecedente familiar (AJAX).
     */
    public function storeFamilyHistory(Request $request, Patient $patient): JsonResponse
    {
        $doctor = $this->getAuthenticatedDoctor();
        $this->ensurePatientRelation($patient, $doctor->id);

        $validated = $request->validate([
            'condition' => 'required|string|max:255',
            'relationship' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $history = PatientFamilyHistory::create([
                'patient_id' => $patient->id,
                'condition' => $validated['condition'],
                'relationship' => $validated['relationship'],
                'notes' => $validated['notes'],
            ]);

            return response()->json(['success' => true, 'message' => 'Antecedente familiar registrado con éxito.', 'history' => $history]);
        } catch (Throwable $e) {
            Log::error("Error al registrar antecedente familiar para paciente {$patient->id}", ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'No se pudo registrar el antecedente.'], 500);
        }
    }
}