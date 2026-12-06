{{-- publicaciones-web: cola de moderación de publicaciones. Recibe $publications (paginador), $filter, $q y $counts --}}
@php
    $fmt = fn ($d) => $d ? $d->locale('es')->translatedFormat('j M Y, g:i a') : '—';
    $badge = [
        'pending'  => 'bg-amber-100 text-amber-800',
        'approved' => 'bg-emerald-100 text-emerald-800',
        'rejected' => 'bg-red-100 text-red-800',
        'hidden'   => 'bg-slate-200 text-slate-700',
    ];
    $tabs = [
        'pending'  => 'Por revisar',
        'approved' => 'Publicadas',
        'rejected' => 'Rechazadas',
        'hidden'   => 'Ocultas',
        'all'      => 'Todas',
    ];
@endphp

<div class="mb-6">
    <h2 class="text-2xl font-black text-slate-800">Publicaciones de médicos</h2>
    <p class="text-sm text-slate-500">Revisa lo que escriben los médicos antes de que se vea en el sitio. Las marcadas «Editada» ya estaban publicadas y siguen visibles mientras las revisas.</p>
</div>

@if(session('success'))
    <div class="p-4 mb-4 text-sm text-emerald-800 rounded-xl bg-emerald-50 border border-emerald-200">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="p-4 mb-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200">{{ session('error') }}</div>
@endif

<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-5">
    <div class="flex flex-wrap gap-2">
        @foreach($tabs as $key => $label)
            <a href="{{ url('/administrator/publications') }}?f={{ $key }}{{ $q !== '' ? '&q=' . urlencode($q) : '' }}"
               class="px-3.5 py-1.5 rounded-full text-sm font-semibold border transition {{ $filter === $key ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                {{ $label }}@if(isset($counts[$key])) <span class="opacity-70">({{ $counts[$key] }})</span>@endif
            </a>
        @endforeach
    </div>
    <form method="GET" action="{{ url('/administrator/publications') }}" class="flex gap-2">
        <input type="hidden" name="f" value="{{ $filter }}">
        <input type="text" name="q" value="{{ $q }}" placeholder="Título, médico o correo" class="rounded-xl border-slate-300 text-sm w-60">
        <button class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-bold">Buscar</button>
    </form>
</div>

@if($publications->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-400">
        <p class="text-sm font-medium">{{ $filter === 'pending' && $q === '' ? 'No hay publicaciones por revisar' : 'No hay publicaciones con ese filtro' }}</p>
    </div>
@else
    <div class="space-y-3">
        @foreach($publications as $p)
            <a href="{{ url('/administrator/publications/' . $p->id) }}" class="block bg-white rounded-2xl border border-slate-200 hover:border-blue-300 p-5 transition">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full {{ $badge[$p->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $p->statusLabel() }}</span>
                    @if($p->isEditedAwaitingReview())
                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800">Editada</span>
                    @endif
                    @foreach($p->categories as $c)
                        <span class="text-xs text-slate-500 border border-slate-200 rounded-full px-2 py-0.5">{{ $c->name }}</span>
                    @endforeach
                </div>
                <h3 class="font-bold text-slate-800">{{ $p->title }}</h3>
                <p class="text-xs text-slate-500 mt-1">
                    {{ $p->doctor?->user?->name ?? 'Médico' }}
                    @if($p->doctor && $p->doctor->specialties->isNotEmpty()) · {{ $p->doctor->specialties->pluck('name')->first() }} @endif
                    · Enviada {{ $fmt($p->created_at) }}
                    @if($p->content_updated_at) · Editada {{ $fmt($p->content_updated_at) }} @endif
                </p>
            </a>
        @endforeach
    </div>
    <div class="mt-6">{{ $publications->links() }}</div>
@endif
