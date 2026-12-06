{{-- planes-admin: lista de planes --}}
@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('administrator.dashboard')],
    ['name' => 'Planes'],
];
$roles = ['doctor' => 'Médico', 'clinic' => 'Clínica', 'patient' => 'Paciente'];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="py-12 bg-gray-50 min-h-screen">
        <div class="sm:px-6 lg:px-10">

            @if (session('status'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded shadow-sm">{{ session('status') }}</div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                <div class="p-6 text-gray-900">
                    <div class="mb-6">
                        <h2 class="text-2xl font-bold text-gray-800">Planes</h2>
                        <p class="text-sm text-gray-500 mt-1">Precios, cupos, publicaciones y funciones de cada plan. Los cambios se ven de inmediato en la página de planes y en los cupos de cada cuenta.</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-100 border-b border-gray-200 text-gray-600 text-sm font-semibold uppercase tracking-wider">
                                    <th class="p-4">Plan</th>
                                    <th class="p-4">Para</th>
                                    <th class="p-4">Precio</th>
                                    <th class="p-4">Cuentas</th>
                                    <th class="p-4">Publicaciones</th>
                                    <th class="p-4">Estado</th>
                                    <th class="p-4 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 text-sm">
                                @foreach ($plans as $plan)
                                    @php $accounts = (int) ($doctors[$plan->id] ?? 0) + (int) ($clinics[$plan->id] ?? 0); @endphp
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="p-4 font-bold text-gray-800">
                                            {{ $plan->name }}
                                            <span class="block font-mono text-xs font-normal text-gray-400">{{ $plan->slug }}</span>
                                        </td>
                                        <td class="p-4">{{ $roles[$plan->applicable_role] ?? $plan->applicable_role }}</td>
                                        <td class="p-4 font-semibold">
                                            {{ (float) $plan->price > 0 ? '$' . number_format((float) $plan->price, 0, ',', '.') : 'Gratis' }}
                                            @if ((float) $plan->price > 0)<span class="block text-xs font-normal text-gray-400">{{ $plan->durationLabel() }}</span>@endif
                                        </td>
                                        <td class="p-4 text-gray-600">
                                            {{ $accounts }}
                                            @if ((int) ($subs[$plan->id] ?? 0) > 0)
                                                <span class="block text-xs text-gray-400">{{ (int) $subs[$plan->id] }} con pago vigente</span>
                                            @endif
                                        </td>
                                        <td class="p-4 text-gray-600">
                                            {{ $plan->max_publications_per_month }} al mes
                                            <span class="block text-xs text-gray-400">{{ $plan->max_photos_per_publication }} fotos · {{ $plan->max_videos_per_publication }} video · {{ $plan->max_video_seconds }} s</span>
                                        </td>
                                        <td class="p-4">
                                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $plan->active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ $plan->active ? 'Activo' : 'Inactivo' }}</span>
                                        </td>
                                        <td class="p-4 text-right">
                                            <a href="{{ route('administrator.plans.edit', $plan) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-900">Editar</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
