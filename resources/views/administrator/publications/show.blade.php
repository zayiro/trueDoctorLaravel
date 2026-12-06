{{-- publicaciones-web: revisar una publicación --}}
@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('administrator.dashboard')],
    ['name' => 'Validación de Documentos', 'href' => route('administrator.validation.index')],
    ['name' => 'Publicaciones', 'href' => url('/administrator/publications')],
    ['name' => \Illuminate\Support\Str::limit($publication->title, 40)],
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="max-w-5xl mx-auto px-4 py-8">
        @include('administrator.publications._review')
    </div>
</x-admin-layout>
