{{-- publicaciones-panel: lista de publicaciones del médico --}}
@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
    ['name' => 'Publicaciones'],
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="max-w-5xl mx-auto px-4 py-8">
        @include('partner.publications._list')
    </div>
</x-admin-layout>
