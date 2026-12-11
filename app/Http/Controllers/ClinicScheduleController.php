<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Address;
use App\Models\Unavailability; // Inyectado para el mapeo analítico de ausencias
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\Scheduling\ScheduleBlockException;
use App\Services\Scheduling\ScheduleBlocks;
use App\Support\Weekdays;

class ClinicScheduleController extends Controller
{
    public function __construct(private readonly ScheduleBlocks $blocks)
    {
    }

    /**
     * Helper metodológico para capturar el contexto comercial de la clínica de forma segura.
     */
    private function getClinicContext()
    {
        $user = Auth::user();
        if ($user->role !== 'clinic') {
            abort(403, 'Acceso exclusivo para clínicas habilitadas.');
        }
        return $user->clinic ?? abort(404, 'Perfil de centro médico no encontrado.');
    }

    /**
     * Listar la grilla horaria actual de los especialistas en las sedes físicas de la clínica.
     */
    public function index(Request $request)
    {
        $clinic = $this->getClinicContext();

        // 1. Obtener únicamente las sedes físicas o consultorios vigentes de esta clínica
        $addresses = Address::where('clinic_id', $clinic->id)
            ->whereNull('doctor_id')
            ->whereNull('deleted_at')
            ->get();

        // Resolver de forma segura la sede física activa para el cronograma (por defecto la primera)
        $addressId = $request->input('address_id', $addresses->first()?->id);
        $address = $addresses->firstWhere('id', $addressId);

        // Si la clínica no posee infraestructura registrada, evitamos excepciones de objeto nulo en Blade
        if (!$address) {
            return view('partner.schedules.index', [
                'address' => null,
                'schedules' => collect(),
                'schedulesByDay' => collect(),
                'unavailabilities' => collect(),
                'availableDoctors' => collect(),
                'addresses' => collect(),
                'isReadOnly' => false,
                'daysMap' => Weekdays::names()
            ])->with('error', 'Por favor, registre primero una sede física para su clínica.');
        }

        // 2. Recuperar el Staff de médicos aprobados en la nómina corporativa
        $availableDoctors = $clinic->doctors()
            ->where('clinic_doctor.status', 'approved')
            ->with('user')
            ->get();

        // 3. Consultar los horarios semanales vigentes de la sede seleccionada
        $schedules = Schedule::where('address_id', $address->id)
            ->where('is_active', true)
            ->with(['doctor.user', 'address'])
            ->orderBy('day')
            ->orderBy('start_time')
            ->get();

        // 4. Extraer las ausencias vigentes de todo el staff adscrito para la sección secundaria
        $doctorIds = $availableDoctors->pluck('id')->toArray();
        $unavailabilities = Unavailability::whereIn('doctor_id', $doctorIds)
            ->where('end_date', '>=', now()->toDateString())
            ->with('doctor.user')
            ->orderBy('start_date', 'asc')
            ->get();

        // Mapeo e indexación grupal para que coincida milimétricamente con las directivas de tu Blade (1=Lun, 7=Dom)
        $schedulesByDay = $schedules->groupBy('day');
        $daysMap = Weekdays::names();

        // BANDERAS REQUISITO: Al ser el rol corporativo de la clínica administrando, la escritura está habilitada
        $isReadOnly = false;

        // 🌟 LA MAGIA: Apuntamos al Blade unificado pasando todas las llaves requeridas por la UI para borrar el error
        return view('partner.clinic.schedules.index', compact(
            'address', 
            'schedules', 
            'schedulesByDay', 
            'unavailabilities', 
            'availableDoctors', 
            'addresses', 
            'isReadOnly', 
            'daysMap'
        ));
    }

    /**
     * Registrar un bloque de atención horaria semanal para un especialista, con clonación a otros días.
     * Los cruces con otros bloques del especialista y la escritura son de ScheduleBlocks
     * (la misma regla que usa el consultorio particular).
     */
    public function store(Request $request)
    {
        $clinic = $this->getClinicContext();

        // 1. Validaciones de formato estrictas
        $validated = $request->validate([
            'doctor_id'      => 'required|exists:doctors,id',
            'address_id'     => 'required|exists:addresses,id',
            'day'            => 'required|integer|min:1|max:7', // Día principal de origen (1=Lun, 7=Dom)
            'start_time'     => 'required|date_format:H:i',
            'end_time'       => 'required|date_format:H:i|after:start_time',
            'replicate_days' => 'nullable|array', // Checkboxes dinámicos de Alpine
            'replicate_days.*' => 'integer|min:1|max:7',
        ]);

        // Confirmar propiedad de la sede y vigencia del doctor en el staff
        $address = Address::where('id', $validated['address_id'])->where('clinic_id', $clinic->id)->firstOrFail();
        $isDoctorInStaff = $clinic->doctors()->where('doctor_id', $validated['doctor_id'])->where('clinic_doctor.status', 'approved')->exists();

        if (!$isDoctorInStaff) {
            return back()->with('error', 'El especialista seleccionado no forma parte activa de tu staff médico aprobado.');
        }

        // Día principal + los clonados, sin repetir
        $days = collect([$validated['day']])
            ->merge($validated['replicate_days'] ?? [])
            ->map(fn ($day) => (int) $day)
            ->unique();

        $times = [];
        foreach ($days as $day) {
            $times[$day] = [$validated['start_time'], $validated['end_time']];
        }

        try {
            $this->blocks->create($address, (int) $validated['doctor_id'], $times);
        } catch (ScheduleBlockException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        // Redirección con parámetros limpios para mantener la sede activa en pantalla tras el envío
        return redirect()->route('partner.clinic.schedules.index', ['address_id' => $validated['address_id']])
            ->with('success', 'La jornada horaria y sus respectivas replicaciones masivas han sido sincronizadas con éxito.');
    }

    /**
     * Quitar un bloque horario semanal del especialista (se apaga; no se puede si tiene citas agendadas).
     */
    public function destroy(Schedule $schedule)
    {
        $clinic = $this->getClinicContext();

        // Validar propiedad de la sede del horario antes de impactar la base de datos
        $isOwner = Address::where('id', $schedule->address_id)->where('clinic_id', $clinic->id)->exists();
        if (!$isOwner) {
            abort(403, 'Operación denegada.');
        }

        $addressId = $schedule->address_id;

        try {
            $this->blocks->disable($schedule);
        } catch (ScheduleBlockException $e) {
            return redirect()->route('partner.clinic.schedules.index', ['address_id' => $addressId])
                ->with([
                    'schedule_conflicts' => $e->summary(),
                    'error'              => $e->getMessage(),
                ]);
        }

        return redirect()->route('partner.clinic.schedules.index', ['address_id' => $addressId])
            ->with('success', 'El horario de atención ha sido removido. El motor de búsquedas ha liberado el espacio en la web.');
    }
}
