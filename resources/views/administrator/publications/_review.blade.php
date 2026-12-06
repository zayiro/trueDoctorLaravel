{{-- publicaciones-web: contenido completo de una publicación para decidir. Recibe $publication y $cie10 --}}
@php
    $fmt = fn ($d) => $d ? $d->locale('es')->translatedFormat('j M Y, g:i a') : '—';
    $doctor = $publication->doctor;
    $badge = [
        'pending'  => 'bg-amber-100 text-amber-800',
        'approved' => 'bg-emerald-100 text-emerald-800',
        'rejected' => 'bg-red-100 text-red-800',
        'hidden'   => 'bg-slate-200 text-slate-700',
    ];
    $canApprove = $publication->status === 'pending' || $publication->status === 'rejected' || $publication->isEditedAwaitingReview();
    $canReject  = in_array($publication->status, ['pending', 'approved'], true);
    $rethusNote = null;
    if ($doctor) {
        if ($doctor->usesRethus()) {
            $rethusNote = $doctor->hasValidRethus()
                ? 'ReTHUS vigente' . ($doctor->rethus_expires_at ? ' hasta ' . $doctor->rethus_expires_at->locale('es')->translatedFormat('j M Y') : '')
                : 'ReTHUS NO vigente: aunque se apruebe, no se verá hasta que lo renueve';
        } else {
            $rethusNote = 'Verificación manual de la cuenta';
        }
    }
@endphp

@if($errors->any())
    <div class="p-4 mb-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200">{{ $errors->first() }}</div>
@endif

<div class="flex flex-wrap items-center gap-2 mb-2">
    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full {{ $badge[$publication->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $publication->statusLabel() }}</span>
    @if($publication->isEditedAwaitingReview())
        <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800">Editada</span>
    @endif
</div>
<h2 class="text-2xl font-black text-slate-800 mb-1">{{ $publication->title }}</h2>
<p class="text-xs text-slate-500 mb-5">
    Enviada {{ $fmt($publication->created_at) }}
    @if($publication->published_at) · Publicada {{ $fmt($publication->published_at) }} @endif
    @if($publication->content_updated_at) · Texto editado {{ $fmt($publication->content_updated_at) }} @endif
    @if($publication->reviewed_at) · Última revisión {{ $fmt($publication->reviewed_at) }}@if($publication->reviewer) por {{ $publication->reviewer->name }}@endif @endif
</p>

<div class="grid md:grid-cols-3 gap-6">
    <div class="md:col-span-2 space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <div class="text-slate-700 leading-relaxed space-y-3">
                @foreach(preg_split('/\R{2,}/', trim($publication->body)) as $para)
                    <p>{!! nl2br(e($para)) !!}</p>
                @endforeach
            </div>
        </div>

        @if($publication->media->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h3 class="font-bold text-slate-800 mb-3">Fotos y video</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($publication->media as $m)
                        @if($m->isVideo())
                            <video controls preload="metadata" class="w-full rounded-xl bg-black col-span-2"><source src="{{ $m->url }}"></video>
                        @else
                            <a href="{{ $m->url }}" target="_blank" rel="noopener"><img src="{{ $m->url }}" alt="" class="w-full h-32 object-cover rounded-xl border border-slate-200"></a>
                        @endif
                    @endforeach
                </div>
                <p class="text-xs text-slate-500 mt-3">
                    {{ $publication->patient_consent_confirmed_at ? 'El médico confirmó el permiso de los pacientes el ' . $fmt($publication->patient_consent_confirmed_at) . '.' : 'Sin confirmación de permiso de pacientes registrada.' }}
                </p>
            </div>
        @endif
    </div>

    <div class="space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 text-sm">
            <h3 class="font-bold text-slate-800 mb-2">Médico</h3>
            <p class="text-slate-700">{{ $doctor?->user?->name ?? '—' }}</p>
            @if($doctor && $doctor->specialties->isNotEmpty())<p class="text-slate-500 text-xs">{{ $doctor->specialties->pluck('name')->implode(', ') }}</p>@endif
            @if($doctor?->user?->email)<p class="text-slate-500 text-xs">{{ $doctor->user->email }}</p>@endif
            @if($rethusNote)<p class="text-xs mt-2 {{ str_contains($rethusNote, 'NO vigente') ? 'text-red-700 font-semibold' : 'text-slate-500' }}">{{ $rethusNote }}</p>@endif

            <h3 class="font-bold text-slate-800 mt-4 mb-2">Categorías</h3>
            <div class="flex flex-wrap gap-1.5">
                @forelse($publication->categories as $c)
                    <span class="text-xs text-slate-600 border border-slate-200 rounded-full px-2 py-0.5">{{ $c->name }}</span>
                @empty
                    <span class="text-xs text-slate-400">Sin categorías</span>
                @endforelse
            </div>

            <h3 class="font-bold text-slate-800 mt-4 mb-2">CIE-10</h3>
            <div class="flex flex-wrap gap-1.5">
                @forelse($cie10 as $c)
                    <span class="text-xs text-slate-600 bg-slate-100 rounded-full px-2 py-0.5" title="{{ $c->description }}">{{ $c->code }}</span>
                @empty
                    <span class="text-xs text-slate-400">Ninguno</span>
                @endforelse
            </div>

            @if($publication->status === 'rejected' && $publication->rejection_reason)
                <h3 class="font-bold text-slate-800 mt-4 mb-1">Motivo del rechazo</h3>
                <p class="text-xs text-red-700">{{ $publication->rejection_reason }}</p>
            @endif

            @if($publication->status === 'approved' && \Illuminate\Support\Facades\Route::has('publications.show'))
                <a href="{{ route('publications.show', $publication->slug) }}" target="_blank" class="inline-block mt-4 text-xs font-bold text-blue-700 hover:underline">Ver publicada →</a>
            @endif
        </div>

        @if($publication->status === 'hidden')
            <div class="p-4 text-xs text-slate-600 rounded-xl bg-slate-100 border border-slate-200">El médico ocultó esta publicación. No hay nada que decidir hasta que la muestre de nuevo.</div>
        @endif

        @if($canApprove)
            <form method="POST" action="{{ url('/administrator/publications/' . $publication->id . '/approve') }}">
                @csrf
                <button class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-xl text-sm transition">
                    {{ $publication->isEditedAwaitingReview() ? 'Aprobar los cambios' : 'Aprobar y publicar' }}
                </button>
            </form>
        @endif

        @if($canReject)
            <form method="POST" action="{{ url('/administrator/publications/' . $publication->id . '/reject') }}" class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2">
                @csrf
                <label class="block text-sm font-bold text-slate-800" for="reason">Rechazar</label>
                <textarea id="reason" name="reason" rows="4" maxlength="500" required class="w-full rounded-xl border-slate-300 text-sm" placeholder="Explica qué debe corregir el médico (le llega por correo)">{{ old('reason') }}</textarea>
                <button class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-2.5 rounded-xl text-sm transition">Rechazar y avisar</button>
                @if($publication->status === 'approved')
                    <p class="text-xs text-slate-500">Si la rechazas, deja de verse en el sitio.</p>
                @endif
            </form>
        @endif
    </div>
</div>
