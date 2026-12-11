<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Schedule;
use App\Models\Unavailability;
use App\Models\Clinic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\Scheduling\ScheduleBlockException;
use App\Services\Scheduling\ScheduleBlocks;
use App\Support\Weekdays;

class ScheduleController extends Controller
{
    public function __construct(private readonly ScheduleBlocks $blocks)
    {
    }

    /**
     * Obtiene el modelo del perfil propietario legal según el espacio de trabajo activo en sesión.
     * 🛡️ GOBERNADO POR CONTEXTO: Inmune a fallos de roles cruzados en opendoctor.online
     */
    private function getOwner()
    {
        $user = Auth::user();
        $context = session('doctor_context');
        
        if (isset($context['type']) && $context['type'] === 'clinic') {
            return Clinic::with(['plan', 'addresses'])->find($context['id']);
        }
        
        if ($user->role === 'clinic') {
            return $user->clinic()->with(['plan', 'addresses'])->first();
        }
        
        return $user->doctor()->with(['plan', 'addresses'])->first();
    }

    /**
     * Filtro estricto de seguridad multi-inquilino gobernado por el contexto de co-propiedad.
     */
    private function authorizeAddressOwner(Address $address)
    {
        $user = Auth::user();
        $context = session('doctor_context');

        if ($user->role === 'clinic' || (isset($context['type']) && $context['type'] === 'clinic')) {
            $clinicId = ($user->role === 'clinic') ? $user->clinic->id : $context['id'];
            
            if ((int)$address->clinic_id !== (int)$clinicId) {
                abort(403, 'No posees privilegios de acceso sobre esta sede institucional.');
            }

            if ($user->role === 'doctor') {
                $isLinked = DB::table('clinic_doctor')
                    ->where('clinic_id', $clinicId)
                    ->where('doctor_id', $user->doctor->id)
                    ->where('status', 'approved')
                    ->exists();

                if (!$isLinked) {
                    abort(403, 'No posees permisos de gestión vigentes en la nómina de esta clínica.');
                }
            }
            return; 
        }

        if ($user->role === 'doctor' && ($context['type'] ?? 'particular') === 'particular') {
            if ((int)$address->doctor_id !== (int)$user->doctor->id || !is_null($address->clinic_id)) {
                abort(403, 'No posees privilegios de administración sobre esta sede privada.');
            }
        }
    }

    /**
     * Muestra la lista de horarios y turnos de la sede de forma analítica y adaptativa.
     */
    public function index(Address $address)
    {
        $this->authorizeAddressOwner($address);
        $user = Auth::user();
        $context = session('doctor_context');
        $owner = $this->getOwner();

        if (!$owner) {
            return redirect()->back()->with('error', 'Perfil comercial o institucional propietario no encontrado.');
        }

        $daysMap = Weekdays::names();

        $isReadOnly = (isset($context['type']) && $context['type'] === 'clinic');

        // ESCENARIO A: Contexto de Clínica Corporativa
        if ($isReadOnly || $user->role === 'clinic') {
            
            if ($user->role === 'clinic') {
                // 🔒 CORRECCIÓN: Solo horarios activos
                $schedules = Schedule::where('address_id', $address->id)
                    ->where('is_active', true)
                    ->with('doctor.user')
                    ->orderBy('day')
                    ->orderBy('start_time')
                    ->get();
                
                $doctorIds = $owner->doctors()->wherePivot('status', 'approved')->pluck('doctors.id')->toArray();
                $availableDoctors = $owner->doctors()->wherePivot('status', 'approved')->with('user')->get();
                $isReadOnly = false;
            } else {
                // 🔒 CORRECCIÓN: Solo horarios activos del doctor invitado
                $schedules = Schedule::where('address_id', $address->id)
                    ->where('is_active', true)
                    ->where('doctor_id', $user->doctor->id)
                    ->with('doctor.user')
                    ->orderBy('day')
                    ->orderBy('start_time')
                    ->get();

                $doctorIds = [$user->doctor->id];
                $availableDoctors = collect([$user->doctor]);
            }

            $unavailabilities = Unavailability::whereIn('doctor_id', $doctorIds)
                ->where('end_date', '>=', now()->toDateString())
                ->with('doctor.user')
                ->orderBy('start_date', 'asc')
                ->get();
            
            $addresses = $owner->addresses()->where('status', true)->get();
        } 
        // ESCENARIO B: Contexto de Consultorio Particular Autónomo
        else {
            $doctor = $user->doctor;

            // 🔒 CORRECCIÓN: Solo horarios activos
            $schedules = Schedule::where('address_id', $address->id)
                ->where('is_active', true)
                ->with('doctor.user')
                ->orderBy('day')
                ->orderBy('start_time')
                ->get();

            $unavailabilities = Unavailability::where('doctor_id', $doctor->id)
                ->where('end_date', '>=', now()->toDateString())
                ->orderBy('start_date', 'asc')
                ->get();
                
            $availableDoctors = collect([$doctor]);
            $addresses = Address::where('doctor_id', $doctor->id)->whereNull('clinic_id')->where('status', true)->get();
        }

        $schedulesByDay = $schedules->groupBy('day');

        // 🔒 CORRECCIÓN CRÍTICA: Pasar $currentContext para la vista de addresses
        $currentContext = $context ?? [
            'type'  => 'particular',
            'id'    => null,
            'name'  => 'Consultorio Particular',
            'photo' => null,
        ];

        return view('partner.schedules.index', compact(
            'address', 
            'schedules', 
            'schedulesByDay',
            'unavailabilities', 
            'availableDoctors', 
            'addresses',
            'isReadOnly',
            'daysMap',
            'currentContext'
        ));
    }

    /**
     * Muestra el formulario para modificar franjas horarias por lotes.
     */
    public function edit(Address $address)
    {
        $this->authorizeAddressOwner($address);
        $context = session('doctor_context');

        if (isset($context['type']) && $context['type'] === 'clinic') {
            abort(403, 'Acción denegada: Los horarios institucionales solo son modificables por la administración central.');
        }

        $schedules = $address->schedules()->with('doctor.user')->orderBy('day')->get();
        return view('partner.schedules.edit', compact('address', 'schedules'));
    }

    /**
     * Guarda en lote los cambios de los bloques horarios de la sede.
     * Todo o nada: ScheduleBlocks revisa los cruces y las citas agendadas antes de guardar nada.
     */
    public function update(Request $request, Address $address)
    {
        $this->authorizeAddressOwner($address);
        $context = session('doctor_context');

        if (isset($context['type']) && $context['type'] === 'clinic') {
            abort(403, 'Acción denegada. No posees permisos de escritura sobre la infraestructura institucional.');
        }

        $request->validate([
            'schedules.*.start_time' => ['required'],
            'schedules.*.end_time'   => ['required', 'after:schedules.*.start_time'],
        ], [
            'schedules.*.end_time.after' => 'La hora de finalización debe ser estrictamente posterior a la hora de inicio.',
        ]);

        $rows = [];
        foreach ((array) $request->input('schedules', []) as $id => $data) {
            $rows[(int) $id] = [
                'start'  => $data['start_time'] ?? null,
                'end'    => $data['end_time'] ?? null,
                'active' => isset($data['is_active']),
            ];
        }

        try {
            $this->blocks->update($address, $rows);
        } catch (ScheduleBlockException $e) {
            return back()
                ->withErrors(['schedule_conflict' => $e->getMessage()])
                ->with('schedule_conflicts', $e->summary())
                ->withInput();
        }

        return redirect()->route('partner.schedules.index', $address->id)
            ->with('success', 'Los horarios y turnos de la sede han sido actualizados en lote.');
    }

    /**
     * Registra franjas horarias controlando la disponibilidad física de la sede y el contexto activo.
     * Acepta DOS formatos:
     * - Formato A (index.blade.php): day + start_time + end_time + replicate_days[] (strings)
     * - Formato B (form.blade.php): active_days[] + start_time[day] + end_time[day] (arrays)
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $context = session('doctor_context');
        $owner = $this->getOwner();

        if (isset($context['type']) && $context['type'] === 'clinic') {
            abort(403, 'Operación no permitida: Los horarios institucionales son gestionados exclusivamente por la clínica.');
        }

        // 🔍 DETECTAR QUÉ FORMATO VIENE DEL FORMULARIO
        $isBatchFormat = $request->has('active_days'); // Formato B: arrays
        $isSingleFormat = $request->has('day'); // Formato A: strings

        if ($isBatchFormat) {
            // Formato B: form.blade.php (editar en lote)
            $request->validate([
                'address_id'    => ['required', 'exists:addresses,id,deleted_at,NULL'],
                'active_days'   => ['required', 'array', 'min:1'],
                'active_days.*' => ['integer', 'between:1,7'],
                'start_time'    => ['required', 'array'],
                'end_time'      => ['required', 'array'],
            ], [
                'active_days.required' => 'Debes seleccionar al menos un día de la semana.',
                'active_days.min'      => 'Debes seleccionar al menos un día de la semana.',
            ]);
        } elseif ($isSingleFormat) {
            // Formato A: index.blade.php (agregar turno individual)
            $request->validate([
                'address_id'     => ['required', 'exists:addresses,id,deleted_at,NULL'],
                'day'            => ['required', 'integer', 'between:1,7'],
                'replicate_days' => ['nullable', 'array'],
                'replicate_days.*' => ['integer', 'between:1,7'],
                'start_time'     => ['required', 'date_format:H:i'],
                'end_time'       => ['required', 'date_format:H:i', 'after:start_time'],
            ], [
                'end_time.after' => 'La hora de finalización debe ser estrictamente posterior a la hora de inicio.',
                'start_time.date_format' => 'El formato de hora de inicio debe ser HH:MM.',
                'end_time.date_format' => 'El formato de hora de finalización debe ser HH:MM.',
            ]);
        } else {
            return back()->withErrors(['error' => 'Formato de formulario no reconocido.'])->withInput();
        }

        if ($user->role === 'clinic') {
            $request->validate([
                'doctor_id' => [
                    'required',
                    'exists:doctors,id',
                    function ($attribute, $value, $fail) use ($owner) {
                        $isStaff = $owner->doctors()
                            ->where('doctors.id', $value)
                            ->where('clinic_doctor.status', 'approved')
                            ->exists();
                        if (!$isStaff) {
                            $fail('El especialista seleccionado no se encuentra activo en tu nómina institucional.');
                        }
                    }
                ]
            ]);
        }

        $address = Address::findOrFail($request->address_id);
        $this->authorizeAddressOwner($address);

        $targetDoctorId = ($user->role === 'clinic') ? $request->doctor_id : $user->doctor->id;

        // Días a registrar con su rango (ambos formatos terminan en el mismo arreglo).
        $times = [];
        if ($isBatchFormat) {
            foreach (collect($request->input('active_days', []))->map(fn ($day) => Weekdays::normalize((int) $day))->unique() as $day) {
                $times[$day] = [$request->input("start_time.{$day}"), $request->input("end_time.{$day}")];
            }
        } else {
            // Formato A: día base + replicate_days
            foreach (collect($request->input('replicate_days', []))->push($request->day)->map(fn ($day) => (int) $day)->unique() as $day) {
                $times[$day] = [$request->start_time, $request->end_time];
            }
        }

        // Los cruces con otros bloques del doctor y la escritura son de ScheduleBlocks (una sola regla para todos).
        try {
            $created = $this->blocks->create($address, (int) $targetDoctorId, $times);
        } catch (ScheduleBlockException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return back()->with('success', "¡{$created} bloque(s) de agenda agregado(s) correctamente!");
    }

    /**
     * Quita un bloque horario (lo apaga). No se puede si tiene citas agendadas.
     */
    public function destroy(Schedule $schedule)
    {
        $this->authorizeAddressOwner($schedule->address);
        $context = session('doctor_context');

        if (isset($context['type']) && $context['type'] === 'clinic') {
            abort(403, 'Acción denegada: No posees permisos administrativos para alterar turnos de la infraestructura institucional.');
        }

        try {
            $this->blocks->disable($schedule);
        } catch (ScheduleBlockException $e) {
            return back()->with([
                'schedule_conflicts' => $e->summary(),
                'error'              => $e->getMessage(),
            ]);
        }

        return back()->with('success', 'Franja de horario removida correctamente.');
    }
}
