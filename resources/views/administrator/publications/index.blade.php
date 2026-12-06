{{-- publicaciones-web: cola de moderación de publicaciones --}}
@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('administrator.dashboard')],
    ['name' => 'Validación de Documentos', 'href' => route('administrator.validation.index')],
    ['name' => 'Publicaciones'],
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="max-w-5xl mx-auto px-4 py-8">
        @include('administrator.publications._queue')
    </div>
</x-admin-layout>
