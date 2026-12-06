{{-- publicaciones-panel: editar publicación --}}
@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
    ['name' => 'Publicaciones', 'href' => route('partner.publications.index')],
    ['name' => 'Editar publicación'],
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="max-w-4xl mx-auto px-4 py-8">
        <h2 class="text-2xl font-black text-slate-800 mb-1">Editar publicación</h2>
        @if($publication->status === 'approved')
            <p class="text-sm text-slate-500 mb-6">Tu publicación sigue visible mientras editas. Si cambias el título, el texto o agregas fotos o videos, el equipo revisará los cambios y se mostrará la fecha de actualización.</p>
        @elseif($publication->status === 'rejected')
            <p class="text-sm text-slate-500 mb-6">Corrige lo que se indicó y guarda: la revisaremos de nuevo.</p>
        @else
            <p class="text-sm text-slate-500 mb-6">Tu publicación está en revisión.</p>
        @endif

        @if($blocked)
            @include('partner.publications._blocked', ['blocked' => $blocked])
        @else
            @include('partner.publications._form', ['action' => route('partner.publications.update', $publication), 'method' => 'PUT'])
        @endif
    </div>
</x-admin-layout>
