@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
    ['name' => 'Ajustes de agenda'],
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="space-y-6">

        @if (session('success'))
            <div class="rounded-2xl border border-green-100 bg-green-50 p-4 text-sm font-medium text-green-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-2xl border border-red-100 bg-red-50 p-4 text-sm font-medium text-red-800">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm font-medium text-amber-800">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
            <h1 class="flex items-center gap-2 text-xl font-black text-gray-800">
                <x-ui-icon name="clock" class="h-6 w-6 text-indigo-600" /> Ajustes de agenda
            </h1>
            <p class="mt-1 text-sm leading-relaxed text-gray-500">
                Plazos y límites que usa la agenda de toda la plataforma. Los valores de hoy son los de siempre: no cambia nada hasta que los modifiques.
                Cada médico y clínica ajusta su propia anticipación, horizonte y cancelación en su configuración; aquí están los valores iniciales y los de respaldo.
            </p>

            <form method="POST" action="{{ route('administrator.booking-settings.update') }}" class="mt-6 space-y-8">
                @csrf
                @method('PUT')

                @foreach ($sections as $title => $fields)
                    <section class="space-y-4 {{ $loop->first ? '' : 'border-t border-gray-100 pt-6' }}">
                        <h2 class="text-xs font-black uppercase tracking-wider text-gray-600">{{ $title }}</h2>

                        @foreach ($fields as $key => $field)
                            <div>
                                <label for="{{ $key }}" class="block text-sm font-bold text-gray-800">{{ $field['label'] }}</label>
                                <p class="mt-0.5 text-xs text-gray-500">{{ $field['help'] }}</p>

                                @if ($key === 'timezone')
                                    <select id="{{ $key }}" name="{{ $key }}" class="mt-1 w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:w-80">
                                        @foreach ($zones as $zone)
                                            <option value="{{ $zone }}" @selected(old($key, $values[$key]) === $zone)>{{ $zone }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <div class="mt-1 flex items-center gap-2">
                                        <input id="{{ $key }}" name="{{ $key }}" type="number" inputmode="numeric" min="{{ $field['min'] }}" max="{{ $field['max'] }}" step="1"
                                               value="{{ old($key, $values[$key]) }}"
                                               class="w-32 rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <span class="text-xs font-bold text-gray-500">{{ $field['unit'] }}</span>
                                        <span class="text-[11px] text-gray-400">({{ $field['min'] }} a {{ $field['max'] }}; de siempre: {{ $field['default'] }})</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </section>
                @endforeach

                <div class="rounded-2xl border border-sky-100 bg-sky-50 p-4 text-xs leading-relaxed text-sky-900">
                    <strong>Al cambiar la zona horaria</strong> se mueven todas las reglas de la agenda del negocio. Las citas ya agendadas guardan su propia zona y no se alteran.
                </div>

                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-black uppercase tracking-wider text-white shadow-sm hover:bg-indigo-700">
                    <x-ui-icon name="save" class="h-4 w-4" /> Guardar
                </button>
            </form>
        </div>
    </div>
</x-admin-layout>
