{{-- publicaciones-web: tarjeta de una publicación. Recibe $p (con doctor.user, doctor.specialties, categories y media cargados) --}}
@php
    $cover  = \App\Support\PublicationSeo::cover($p);
    $author = \App\Support\PublicationSeo::authorName($p);
    $hasVideo = \App\Support\PublicationSeo::video($p) !== null;
@endphp
<article class="bg-white rounded-2xl border border-slate-200 hover:border-blue-300 hover:shadow-md transition overflow-hidden flex flex-col">
    <a href="{{ route('publications.show', $p->slug) }}" class="block relative bg-slate-100 aspect-[16/9]">
        @if($cover)
            <img src="{{ $cover->url }}" width="640" height="360" alt="{{ $p->title }}" loading="lazy" class="w-full h-full object-cover">
        @else
            <div class="w-full h-full flex items-center justify-center text-slate-300 text-4xl" aria-hidden="true">✚</div>
        @endif
        @if($hasVideo)
            <span class="absolute bottom-2 left-2 text-xs font-bold bg-slate-900/80 text-white px-2 py-0.5 rounded-full">Video</span>
        @endif
    </a>
    <div class="p-5 flex-1 flex flex-col">
        @if($p->categories->isNotEmpty())
            <div class="flex flex-wrap gap-1.5 mb-2">
                @foreach($p->categories as $c)
                    <span class="text-xs font-semibold text-blue-700 bg-blue-50 rounded-full px-2 py-0.5">{{ $c->name }}</span>
                @endforeach
            </div>
        @endif
        <h2 class="font-bold text-slate-800 leading-snug mb-2"><a href="{{ route('publications.show', $p->slug) }}" class="hover:text-blue-700">{{ $p->title }}</a></h2>
        <p class="text-sm text-slate-600 mb-4">{{ \App\Support\PublicationSeo::excerpt($p->body) }}</p>
        <p class="mt-auto text-xs text-slate-500">
            @if($author !== '')Por <strong class="text-slate-700">{{ $author }}</strong> · @endif
            {{ $p->published_at?->locale('es')->translatedFormat('j M Y') }}
        </p>
    </div>
</article>
