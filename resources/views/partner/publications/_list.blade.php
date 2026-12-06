{{-- publicaciones-panel: lista de las publicaciones del médico. Recibe $publications (paginador), $limits y $blocked --}}
@php
    $fmt = fn ($d) => $d ? $d->locale('es')->translatedFormat('j M Y') : null;
    $badge = [
        'pending'  => 'bg-amber-100 text-amber-800',
        'approved' => 'bg-emerald-100 text-emerald-800',
        'rejected' => 'bg-red-100 text-red-800',
        'hidden'   => 'bg-slate-200 text-slate-700',
    ];
    $hasPublicPage = \Illuminate\Support\Facades\Route::has('publications.show');
@endphp

<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-black text-slate-800">Mis publicaciones</h2>
        <p class="text-sm text-slate-500">Comparte lo que sabes con pacientes y colegas. Cada publicación tiene su propia página y ayuda a que te encuentren.</p>
        <p class="text-xs text-slate-500 mt-1">
            Este mes: <strong>{{ $limits['usedPublications'] }}</strong> de <strong>{{ $limits['maxPublications'] }}</strong> publicaciones
            @if($limits['maxVideos'] > 0)
                · <strong>{{ $limits['usedVideos'] }}</strong> de <strong>{{ $limits['maxVideos'] }}</strong> videos
            @else
                · tu plan no incluye videos
            @endif
        </p>
    </div>
    @if(!$blocked)
        <a href="{{ route('partner.publications.create') }}" class="inline-flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl text-sm transition">Nueva publicación</a>
    @endif
</div>

@if(session('success'))
    <div class="p-4 mb-4 text-sm text-emerald-800 rounded-xl bg-emerald-50 border border-emerald-200">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="p-4 mb-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200">{{ session('error') }}</div>
@endif

@if($blocked)
    @include('partner.publications._blocked', ['blocked' => $blocked])
@endif

@if($publications->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-400">
        <p class="text-sm font-medium">Aún no tienes publicaciones</p>
        <p class="text-xs mt-1">Escribe sobre un tema que conozcas bien: una enfermedad frecuente, un procedimiento, consejos de prevención.</p>
    </div>
@else
    <div class="space-y-4">
        @foreach($publications as $p)
            @php
                $cover = $p->media->first(fn ($m) => ! $m->isVideo());
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 md:p-5 flex flex-col md:flex-row gap-4">
                <div class="md:w-40 shrink-0">
                    @if($cover)
                        <img src="{{ $cover->url }}" alt="" class="w-full h-28 md:h-28 object-cover rounded-xl bg-slate-100">
                    @else
                        <div class="w-full h-28 rounded-xl bg-slate-100 flex items-center justify-center text-slate-300 text-xs">Sin foto</div>
                    @endif
                </div>

                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full {{ $badge[$p->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $p->statusLabel() }}</span>
                        @if($p->isEditedAwaitingReview())
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-800">Cambios en revisión</span>
                        @endif
                    </div>
                    <h3 class="text-base font-black text-slate-800 leading-snug">{{ $p->title }}</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Creada el {{ $fmt($p->created_at) }}
                        @if($p->published_at) · Publicada el {{ $fmt($p->published_at) }} @endif
                        @if($p->content_updated_at) · Actualizada el {{ $fmt($p->content_updated_at) }} @endif
                    </p>
                    @if($p->categories->isNotEmpty())
                        <p class="text-xs text-slate-500 mt-1">{{ $p->categories->pluck('name')->implode(' · ') }}</p>
                    @endif

                    @if($p->status === 'rejected' && $p->rejection_reason)
                        <div class="mt-3 p-3 text-xs text-red-800 rounded-xl bg-red-50 border border-red-200">
                            <p class="font-bold mb-0.5">Motivo del rechazo</p>
                            <p>{{ $p->rejection_reason }}</p>
                            <p class="mt-1 text-red-700">Corrígela y vuelve a guardar: la revisaremos de nuevo.</p>
                        </div>
                    @endif

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        @if($p->status === 'approved' && $hasPublicPage)
                            <a href="{{ route('publications.show', $p->slug) }}" target="_blank" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition">Ver publicada</a>
                        @endif
                        @if($p->isEditableByDoctor())
                            <a href="{{ route('partner.publications.edit', $p) }}" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 transition">Editar</a>
                        @endif
                        @if($p->status === 'approved')
                            <form action="{{ route('partner.publications.hide', $p) }}" method="POST">@csrf @method('PATCH')
                                <button type="submit" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition">Ocultar</button>
                            </form>
                        @elseif($p->status === 'hidden')
                            <form action="{{ route('partner.publications.unhide', $p) }}" method="POST">@csrf @method('PATCH')
                                <button type="submit" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 transition">Mostrar de nuevo</button>
                            </form>
                        @endif
                        <form action="{{ route('partner.publications.destroy', $p) }}" method="POST" onsubmit="return confirm('¿Eliminar esta publicación? No se puede deshacer.')">@csrf @method('DELETE')
                            <button type="submit" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 transition">Eliminar</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-6">{{ $publications->links() }}</div>
@endif
