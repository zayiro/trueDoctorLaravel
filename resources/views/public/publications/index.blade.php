{{-- publicaciones-web: listado público de publicaciones. Recibe $publications, $categories, $category, $q y $noindex --}}
@php
    $title = 'Publicaciones de médicos | ' . config('app.name');
    $desc  = 'Artículos, consejos y videos escritos por médicos verificados: enfermedades frecuentes, prevención, procedimientos y salud del día a día.';
@endphp
<x-guest-layout :meta_title="$title" :meta_description="$desc" :meta_robots="$noindex ? 'noindex,follow' : 'index,follow'" :meta_canonical="route('publications.index')">
    @push('meta')
        {!! \App\Support\PublicationSeo::listingJsonLd($publications) !!}
    @endpush

    <div class="max-w-6xl mx-auto px-4 py-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-black text-slate-900 mb-2">Publicaciones de médicos</h1>
            <p class="text-slate-600 max-w-2xl">{{ $desc }}</p>
        </header>

        <form method="GET" action="{{ route('publications.index') }}" class="flex gap-2 mb-5 max-w-xl">
            @if($category)<input type="hidden" name="category" value="{{ $category }}">@endif
            <input type="text" name="q" value="{{ $q }}" maxlength="80" placeholder="Buscar un tema" class="flex-1 rounded-xl border-slate-300 text-sm">
            <button class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold">Buscar</button>
        </form>

        @if($categories->isNotEmpty())
            <div class="flex flex-wrap gap-2 mb-8">
                <a href="{{ route('publications.index') }}" class="px-3.5 py-1.5 rounded-full text-sm font-semibold border {{ ! $category ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">Todas</a>
                @foreach($categories as $c)
                    <a href="{{ route('publications.index', ['category' => $c->slug]) }}" class="px-3.5 py-1.5 rounded-full text-sm font-semibold border {{ $category === $c->slug ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">{{ $c->name }}</a>
                @endforeach
            </div>
        @endif

        @include('public.publications._list', ['publications' => $publications, 'emptyText' => ($category || $q !== '') ? 'No encontramos publicaciones con ese filtro. Prueba con otro tema.' : 'Muy pronto verás aquí las publicaciones de nuestros médicos.'])
    </div>
</x-guest-layout>
