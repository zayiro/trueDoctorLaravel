{{-- planes-admin: editar un plan. Recibe $plan, $groups (PlanFields::groups()) y $activeSubs --}}
@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('administrator.dashboard')],
    ['name' => 'Planes', 'href' => route('administrator.plans.index')],
    ['name' => $plan->name],
];
$roles = ['doctor' => 'Médico', 'clinic' => 'Clínica', 'patient' => 'Paciente'];
$input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm border p-2';
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="py-12 bg-gray-50 min-h-screen">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200 p-6">

                <div class="flex justify-between items-center mb-2">
                    <h2 class="text-2xl font-bold text-gray-800">Editar {{ $plan->name }}</h2>
                    <a href="{{ route('administrator.plans.index') }}" class="text-sm text-gray-600 hover:text-gray-900">← Volver a los planes</a>
                </div>
                <p class="text-xs text-gray-500 mb-6">
                    Para {{ $roles[$plan->applicable_role] ?? $plan->applicable_role }} ·
                    llave <span class="font-mono">{{ $plan->slug }}</span> / <span class="font-mono">{{ $plan->plan }}</span>
                    (el código y los pagos usan estas llaves: no se editan).
                </p>

                @if ($activeSubs > 0)
                    <div class="mb-6 p-4 text-sm text-amber-800 rounded-xl bg-amber-50 border border-amber-200">
                        Este plan tiene <strong>{{ $activeSubs }}</strong> {{ $activeSubs === 1 ? 'cuenta con pago vigente' : 'cuentas con pago vigente' }}.
                        Un cambio de precio o de duración solo aplica a los pagos nuevos; los cupos nuevos sí rigen desde ya para todas las cuentas del plan.
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 p-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200">
                        <p class="font-semibold mb-1">Revisa estos datos:</p>
                        <ul class="list-disc pl-5 space-y-0.5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <form action="{{ route('administrator.plans.update', $plan) }}" method="POST" class="space-y-8">
                    @csrf
                    @method('PUT')

                    @foreach ($groups as $group => $fields)
                        <fieldset class="border border-gray-200 rounded-xl p-5">
                            <legend class="px-2 text-sm font-bold text-gray-700 uppercase tracking-wider">{{ $group }}</legend>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                @foreach ($fields as $key => [$label, $type, $min, $max, $help])
                                    @if ($type === 'bool')
                                        <div class="flex items-start">
                                            <div class="flex items-center h-5">
                                                <input id="{{ $key }}" name="{{ $key }}" type="checkbox" value="1" {{ old($key, session()->hasOldInput() ? null : $plan->{$key}) ? 'checked' : '' }} class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded">
                                            </div>
                                            <div class="ml-3 text-sm">
                                                <label for="{{ $key }}" class="font-medium text-gray-700">{{ $label }}</label>
                                                @if ($help)<p class="text-gray-500 text-xs">{{ $help }}</p>@endif
                                            </div>
                                        </div>
                                    @else
                                        <div class="{{ $key === 'name' ? 'md:col-span-2' : '' }}">
                                            <label for="{{ $key }}" class="block text-sm font-medium text-gray-700">{{ $label }}</label>
                                            <input id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $type === 'money' ? (int) $plan->{$key} : $plan->{$key}) }}"
                                                   type="{{ $type === 'text' ? 'text' : 'number' }}"
                                                   @if ($type !== 'text') min="{{ $min }}" max="{{ $max }}" step="1" @endif
                                                   class="{{ $input }}">
                                            @if ($help)<p class="text-gray-500 text-xs mt-1">{{ $help }}</p>@endif
                                            @error($key)<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach

                    <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                        <a href="{{ route('administrator.plans.index') }}" class="px-4 py-2 bg-gray-100 text-gray-800 rounded-md hover:bg-gray-200 text-sm font-medium">Cancelar</a>
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 text-sm font-medium shadow-sm">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
