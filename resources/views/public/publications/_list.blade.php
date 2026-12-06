{{-- publicaciones-web: rejilla de tarjetas con paginación. Recibe $publications (paginador) y $emptyText (opcional) --}}
@if($publications->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-500">
        <p class="font-medium">{{ $emptyText ?? 'Todavía no hay publicaciones para mostrar.' }}</p>
    </div>
@else
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($publications as $p)
            @include('public.publications._card', ['p' => $p])
        @endforeach
    </div>
    <div class="mt-8">{{ $publications->links() }}</div>
@endif
