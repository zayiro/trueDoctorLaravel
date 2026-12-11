<?php

namespace App\Http\Requests;

use App\Support\Tz;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Formato de los datos de una ausencia. Solo valida el FORMULARIO.
 * La propiedad de la sede, el vínculo del médico con la clínica y los cruces con citas u otras ausencias
 * los resuelven UnavailabilityController y UnavailabilityRules (una sola definición de cada regla).
 */
class StoreUnavailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check();
    }

    public function rules(): array
    {
        $user = Auth::user();
        $context = session('doctor_context');
        $needsAddress = $user && $user->role === 'doctor' && ($context['type'] ?? 'particular') === 'clinic';

        return [
            'doctor_id' => ['nullable', 'integer'],
            'address_id' => [
                $needsAddress ? 'required' : 'nullable',
                'integer',
                Rule::exists('addresses', 'id')->whereNull('deleted_at'),
            ],
            'start_date' => [
                'required',
                'date_format:Y-m-d',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ((string) $value < Carbon::now(Tz::business())->toDateString()) {
                        $fail('La fecha de inicio no puede ser anterior a hoy.');
                    }
                },
            ],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'date_format:H:i', 'required_with:end_time'],
            'end_time' => ['nullable', 'date_format:H:i', 'required_with:start_time', 'after:start_time'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.required' => 'La fecha de inicio es obligatoria.',
            'start_date.date_format' => 'La fecha de inicio no es válida.',
            'end_date.required' => 'La fecha de fin es obligatoria.',
            'end_date.date_format' => 'La fecha de fin no es válida.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'address_id.required' => 'Debes seleccionar una sede para registrar la ausencia en el contexto de una clínica.',
            'address_id.exists' => 'La sede seleccionada no existe o ha sido eliminada.',
            'start_time.date_format' => 'La hora de inicio debe estar en formato HH:MM.',
            'start_time.required_with' => 'Indica también la hora de inicio, o deja ambas horas vacías para bloquear el día completo.',
            'end_time.date_format' => 'La hora de fin debe estar en formato HH:MM.',
            'end_time.required_with' => 'Indica también la hora de fin, o deja ambas horas vacías para bloquear el día completo.',
            'end_time.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
            'reason.max' => 'La razón no puede exceder 255 caracteres.',
        ];
    }
}
