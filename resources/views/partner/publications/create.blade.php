{{-- publicaciones-panel: nueva publicación --}}
@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
    ['name' => 'Publicaciones', 'href' => route('partner.publications.index')],
    ['name' => 'Nueva publicación'],
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="max-w-4xl mx-auto px-4 py-8">
        <h2 class="text-2xl font-black text-slate-800 mb-1">Nueva publicación</h2>
        <p class="text-sm text-slate-500 mb-6">Antes de salir, el equipo de OpenDoctor la revisa. Te avisaremos cuando esté publicada.</p>

        @if($blocked)
            @include('partner.publications._blocked', ['blocked' => $blocked])
        @else
            @include('partner.publications._form', ['action' => route('partner.publications.store'), 'method' => 'POST'])
        @endif
    </div>
</x-admin-layout>
