@php
$breadcrumbs = [
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Enfermedades que atiendo',
    ]
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="container mx-auto max-w-7xl px-4 py-10">

        {{-- Qué es esto y para qué sirve --}}
        <div class="mb-8 rounded-2xl border border-blue-100 bg-blue-50 p-5">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white">
                    <x-ui-icon name="sparkles" class="h-5 w-5" />
                </span>
                <div>
                    <h1 class="text-lg font-bold text-gray-900">Enfermedades que atiendo</h1>
                    <p class="mt-1 text-sm text-gray-700">
                        Cuéntales a tus pacientes qué enfermedades y dolencias has tratado y en cuáles tienes experiencia.
                        Todo lo que agregues aquí se publica en tu perfil público, junto a los síntomas con los que suelen llegar,
                        y <strong>ayuda a que Google te muestre cuando alguien busca esos síntomas</strong>.
                    </p>
                    <p class="mt-2 text-xs text-gray-600">Agrega solo lo que realmente atiendes: así los pacientes que te encuentren son los que necesitas.</p>
                    @if (!empty($publicUrl))
                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener"
                           class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-blue-700 hover:text-blue-800">
                            Ver cómo se ve en mi perfil público
                            <x-ui-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-5">

            {{-- Formulario --}}
            <div class="lg:col-span-2">
                <div class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-xl shadow-gray-100/40 dark:border-gray-700 dark:bg-gray-800 dark:shadow-none">
                    <div class="bg-blue-600 px-6 py-5">
                        <h2 class="text-lg font-bold tracking-tight text-white">Agregar una enfermedad</h2>
                        <p class="mt-1 text-xs text-blue-100">Una a la vez. Puedes agregar todas las que quieras.</p>
                    </div>
                    <div class="p-6 md:p-8">
                        @include('partner.expertises._form', [
                            'action' => route('partner.expertises.store'),
                            'method' => 'POST',
                            'submit' => 'Agregar a mi perfil',
                        ])
                    </div>
                </div>

                <div class="mt-5 rounded-2xl border border-gray-100 bg-white p-5 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    <h3 class="mb-2 flex items-center gap-2 text-sm font-bold text-gray-900 dark:text-gray-100">
                        <x-ui-icon name="tags" class="h-4 w-4 text-blue-600" />
                        Cómo escribir los síntomas
                    </h3>
                    <ul class="space-y-1.5">
                        <li><strong>Como los diría el paciente:</strong> «dolor de cabeza», no «cefalea».</li>
                        <li><strong>Frases cortas y comunes:</strong> «falta de aire», «agruras», «mareos al levantarme».</li>
                        <li><strong>Sin repetir la misma idea</strong> con otras palabras: Google lo lee como relleno.</li>
                        <li><strong>Solo lo que atiendes de verdad.</strong></li>
                    </ul>
                </div>
            </div>

            {{-- Lo que ya tienes --}}
            <div class="space-y-4 lg:col-span-3">
                @if (session('success'))
                    <div class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800" role="alert">
                        <span class="flex items-center gap-2"><x-ui-icon name="check" class="h-4 w-4" />{{ session('success') }}</span>
                        <button type="button" class="font-bold text-emerald-500 hover:text-emerald-700" aria-label="Cerrar" onclick="this.parentElement.remove()">✕</button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="flex items-center gap-2 rounded-2xl border border-red-100 bg-red-50 p-4 text-sm font-semibold text-red-700" role="alert">
                        <x-ui-icon name="exclamation-triangle" class="h-4 w-4" />{{ session('error') }}
                    </div>
                @endif

                <div class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-xl shadow-gray-100/40 dark:border-gray-700 dark:bg-gray-800 dark:shadow-none">
                    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-5 dark:border-gray-700">
                        <h2 class="text-lg font-bold tracking-tight text-gray-900 dark:text-white">Lo que ven tus pacientes</h2>
                        <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">{{ $expertises->count() }} {{ $expertises->count() === 1 ? 'enfermedad' : 'enfermedades' }}</span>
                    </div>

                    @forelse ($expertises as $expertise)
                        <div class="flex flex-col gap-3 border-b border-gray-100 px-6 py-5 last:border-b-0 sm:flex-row sm:items-start sm:justify-between dark:border-gray-700">
                            <div class="min-w-0">
                                <p class="font-bold text-gray-900 dark:text-white">{{ $expertise->disease_name }}</p>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach (\App\Support\ExpertiseText::parse($expertise->symptoms_keywords) as $symptom)
                                        <span class="inline-flex items-center rounded-full border border-blue-100 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800">{{ $symptom }}</span>
                                    @endforeach
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <a href="{{ route('partner.expertises.edit', $expertise->id) }}"
                                   class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-sm transition duration-150 hover:bg-gray-50">
                                    <x-ui-icon name="sliders" class="h-3.5 w-3.5" />
                                    Editar
                                </a>
                                <form action="{{ route('partner.expertises.destroy', $expertise->id) }}" method="POST" class="inline"
                                      onsubmit="return confirm('¿Quitar esta enfermedad de tu perfil público?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-red-100 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-600 shadow-sm transition duration-150 hover:bg-red-100">
                                        <x-ui-icon name="trash" class="h-3.5 w-3.5" />
                                        Quitar
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-14 text-center">
                            <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                                <x-ui-icon name="sparkles" class="h-6 w-6" />
                            </span>
                            <p class="text-sm font-bold text-gray-800 dark:text-gray-200">Aún no has agregado enfermedades</p>
                            <p class="mx-auto mt-1 max-w-sm text-xs text-gray-500">Empieza por las 3 o 4 que más atiendes. Aparecerán en tu perfil público apenas las guardes.</p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</x-admin-layout>
