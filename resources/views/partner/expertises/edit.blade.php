@php
$breadcrumbs = [
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Enfermedades que atiendo',
        'href' => route('partner.expertises.index'),
    ],
    [
        'name' => 'Editar',
    ]
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="container mx-auto max-w-3xl px-4 py-10">
        <div class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-xl shadow-gray-100/40 dark:border-gray-700 dark:bg-gray-800 dark:shadow-none">
            <div class="border-b border-gray-100 px-6 py-5 dark:border-gray-700">
                <h1 class="text-lg font-bold tracking-tight text-gray-900 dark:text-white">Editar «{{ $expertise->disease_name }}»</h1>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Los cambios se ven de inmediato en tu perfil público.</p>
            </div>
            <div class="p-6 md:p-8">
                @include('partner.expertises._form', [
                    'action'    => route('partner.expertises.update', $expertise->id),
                    'method'    => 'PUT',
                    'submit'    => 'Guardar cambios',
                    'expertise' => $expertise,
                    'cancelUrl' => route('partner.expertises.index'),
                ])
            </div>
        </div>
    </div>
</x-admin-layout>
