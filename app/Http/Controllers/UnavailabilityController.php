<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\DoctorUnavailabilityCreated;
use App\Http\Requests\StoreUnavailabilityRequest;
use App\Models\Unavailability;
use App\Models\Address;
use App\Services\Scheduling\UnavailabilityRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class UnavailabilityController extends Controller
{
    /**
     * Resuelve el doctor_id objetivo aplicando filtros estrictos de seguridad de Co-propiedad.
     * 
     *  CORRECCIÓN: Valida que el doctor esté 'approved' en la clínica.
     */
    private function resolveDoctorId(Request $request, $user): int
    {
        if ($user->role === 'clinic') {
            $request->validate(['doctor_id' => 'required|exists:doctors,id']);
            
            // 🔒 VALIDACIÓN: El doctor debe estar aprobado en la clínica
            $isLinked = $user->clinic->doctors()
                ->where('doctor_id', $request->doctor_id)
                ->where('clinic_doctor.status', 'approved')
                ->exists();
            
            if (!$isLinked) {
                abort(403, 'El especialista seleccionado no trabaja para esta clínica o no está aprobado.');
            }
            
            return (int) $request->doctor_id;
        }
        
        // 🔒 VALIDACIÓN: El usuario debe tener perfil médico
        if (!$user->doctor) {
            abort(403, 'Perfil médico no encontrado.');
        }
        
        return (int) $user->doctor->id;
    }

    /**
     * Despacha la vista principal de indisponibilidades inyectando las dependencias por rol o contexto activo.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $context = session('doctor_context');
        $addresses = collect();
        $clinicDoctors = collect();

        // ESCENARIO 1: El actor es una Clínica institucional pura
        if ($user->role === 'clinic') {
            $clinic = $user->clinic;
            $clinicDoctors = $clinic->doctors()
                ->where('clinic_doctor.status', 'approved')
                ->with('user')
                ->get();
            $addresses = Address::where('clinic_id', $clinic->id)
                ->where('status', true)
                ->get();
            $addressIds = $addresses->pluck('id')->toArray();
            
            $unavailabilities = Unavailability::whereIn('address_id', $addressIds)
                ->with(['doctor.user', 'address'])
                ->orderBy('start_date', 'asc')
                ->get();
        }
        // ESCENARIO 2: El actor es un Médico
        else {
            $doctor = $user->doctor;
            
            // Caso A: El médico está operando dentro del contexto de una Clínica Aliada
            if (($context['type'] ?? 'particular') === 'clinic') {
                $clinicId = (int)$context['id'];
                $addresses = Address::where('clinic_id', $clinicId)
                    ->where('status', true)
                    ->get();
                $addressIds = $addresses->pluck('id')->toArray();
                
                $unavailabilities = Unavailability::where('doctor_id', $doctor->id)
                    ->whereIn('address_id', $addressIds)
                    ->with(['doctor.user', 'address'])
                    ->orderBy('start_date', 'asc')
                    ->get();
            }
            // Caso B: El médico opera en su Consultorio Particular
            else {
                $addresses = Address::where('doctor_id', $doctor->id)
                    ->where('status', true)
                    ->get();
                
                $unavailabilities = Unavailability::where('doctor_id', $doctor->id)
                    ->with(['doctor.user', 'address'])
                    ->orderBy('start_date', 'asc')
                    ->get();
            }
        }

        $selectedDoctorId = $request->input('doctor_id');
        $currentContext = $context ?? ['type' => 'particular', 'id' => null];

        return view('partner.unavailabilities.index', compact(
            'unavailabilities',
            'addresses',
            'clinicDoctors',
            'selectedDoctorId',
            'currentContext'
        ));
    }

    /**
     * Valida la pertenencia y propiedad física de la sede si se envía en la petición.
     */
    private function checkAddressOwnership(?int $addressId, $user): void
    {
        if (!$addressId) {
            return; // Ausencia global (sin sede específica)
        }

        $address = Address::find($addressId);
        if (!$address) {
            abort(404, 'La sede seleccionada no existe.');
        }

        $context = session('doctor_context');

        if ($user->role === 'clinic' && $address->clinic_id !== $user->clinic->id) {
            abort(403, 'La sede seleccionada no pertenece a tu clínica institucional.');
        }

        if ($user->role === 'doctor') {
            if (($context['type'] ?? 'particular') === 'clinic') {
                if ((int)$address->clinic_id !== (int)$context['id']) {
                    abort(403, 'La sede seleccionada no corresponde a la clínica activa de tu espacio de trabajo.');
                }
                
                $isLinked = DB::table('clinic_doctor')
                    ->where('clinic_id', $address->clinic_id)
                    ->where('doctor_id', $user->doctor->id)
                    ->where('status', 'approved')
                    ->exists();
                
                if (!$isLinked) {
                    abort(403, 'No tienes privilegios de staff autorizados para esta sede.');
                }
            } else {
                if ($address->doctor_id !== $user->doctor->id) {
                    abort(403, 'La sede seleccionada no te pertenece de forma privada.');
                }
            }
        }
    }


    /**
     * Guarda una ausencia (vacaciones, congreso, bloqueo de horas).
     *
     * El formato lo valida StoreUnavailabilityRequest. Qué citas afecta y cuándo dos ausencias se pisan
     * lo define UnavailabilityRules (una sola definición). Si hay citas afectadas se pide confirmar
     * (force_save) y, al guardar, el evento avisa a los pacientes.
     */
    public function store(StoreUnavailabilityRequest $request)
    {
        $user = Auth::user();

        try {
            return DB::transaction(function () use ($request, $user) {
                $doctorId = $this->resolveDoctorId($request, $user);
                $addressId = $request->filled('address_id') ? (int) $request->input('address_id') : null;
                $this->checkAddressOwnership($addressId, $user);

                $startDate = (string) $request->input('start_date');
                $endDate = (string) $request->input('end_date');
                $startTime = $request->filled('start_time') ? (string) $request->input('start_time') : null;
                $endTime = $request->filled('end_time') ? (string) $request->input('end_time') : null;

                // Primero lo imposible (ausencia repetida), después lo que se puede confirmar (citas afectadas).
                if (UnavailabilityRules::overlapsExisting($doctorId, $startDate, $endDate, $startTime, $endTime, $addressId)) {
                    return back()->with('error', 'Ya existe un bloqueo de agenda en este rango de fechas/horas para este doctor.')
                        ->withInput();
                }

                $affected = UnavailabilityRules::affectedAppointments($doctorId, $startDate, $endDate, $startTime, $endTime, $addressId);

                if ($affected->isNotEmpty() && !$request->boolean('force_save')) {
                    return back()->with('conflict_appointments', $affected)->withInput();
                }

                $unavailability = Unavailability::create([
                    'doctor_id'  => $doctorId,
                    'address_id' => $addressId,
                    'start_date' => $startDate,
                    'end_date'   => $endDate,
                    'start_time' => $startTime,
                    'end_time'   => $endTime,
                    'reason'     => $request->input('reason'),
                ]);

                Log::info('Inasistencia creada exitosamente', [
                    'unavailability_id' => $unavailability->id,
                    'doctor_id' => $doctorId,
                    'affected_appointments_count' => $affected->count(),
                ]);

                // El aviso a los pacientes sale cuando la ausencia ya quedó guardada de verdad.
                DB::afterCommit(fn () => event(new DoctorUnavailabilityCreated($unavailability, $affected)));

                return back()->with('success', $affected->isEmpty()
                    ? 'Ausencia guardada correctamente.'
                    : "Ausencia guardada correctamente. Se avisará a {$affected->count()} paciente(s) afectado(s) para que reagenden.");
            });
        } catch (HttpExceptionInterface | ValidationException $e) {
            throw $e; // 403 / 404 / validación: se muestran tal cual, no como «error al guardar».
        } catch (\Exception $e) {
            Log::error('Error al crear inasistencia', [
                'doctor_id' => $doctorId ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return back()->with('error', 'Error al guardar la inasistencia. Por favor, intenta nuevamente.')
                ->withInput();
        }
    }

    /**
     * Remueve el bloqueo validando jerarquías Multi-tenant estrictas.
     */
    public function destroy(Unavailability $unavailability)
    {
        $user = Auth::user();
        $context = session('doctor_context');

        // Validar propiedad
        if ($user->role === 'clinic') {
            if (empty($unavailability->address_id)) {
                abort(403, 'Las clínicas no pueden remover bloqueos globales de los médicos.');
            }
            
            $ownsAddress = Address::where('id', $unavailability->address_id)
                ->where('clinic_id', $user->clinic->id)
                ->exists();
            
            if (!$ownsAddress) {
                return back()->with('error', 'No tienes autorización para remover ausencias configuradas fuera de tus instalaciones.');
            }
        } else {
            if ($unavailability->doctor_id !== $user->doctor->id) {
                return back()->with('error', 'No tienes permiso para eliminar esta ausencia.');
            }
            
            if (($context['type'] ?? 'particular') === 'clinic') {
                $addressClinicId = Address::where('id', $unavailability->address_id)->value('clinic_id');
                if ((int)$addressClinicId !== (int)$context['id']) {
                    abort(403, 'No posees autorización sobre este registro en el entorno activo.');
                }
            }
        }

        $unavailability->delete();

        return back()->with('success', 'El periodo de indisponibilidad ha sido eliminado. Los turnos vuelven al buscador público.');
    }
}