{{-- publicaciones-web: cabecera y publicaciones de un médico. Recibe $doctor y $publications --}}
@php
    $name = trim((string) ($doctor->user?->name ?? ''));
    $specialty = $doctor->specialties->pluck('name')->implode(', ');
@endphp
<div class="max-w-6xl mx-auto px-4 py-10">
    <nav class="text-xs text-slate-500 mb-4"><a href="{{ route('publications.index') }}" class="hover:text-blue-700">← Publicaciones de médicos</a></nav>
    <header class="mb-8 flex flex-col sm:flex-row sm:items-center gap-4">
        <div class="flex-1">
            <h1 class="text-3xl font-black text-slate-900">Publicaciones de {{ $name }}</h1>
            @if($specialty)<p class="text-slate-600">{{ $specialty }}</p>@endif
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('partner.public.profile', $doctor->slug) }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl text-sm transition">Agendar cita</a>
            <a href="{{ route('partner.profile.show', $doctor->slug) }}" class="bg-white hover:bg-slate-50 text-blue-700 border border-blue-200 font-bold px-5 py-2.5 rounded-xl text-sm transition">Ver perfil</a>
        </div>
    </header>
    @include('public.publications._list', ['publications' => $publications])
</div>
