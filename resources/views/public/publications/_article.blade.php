{{-- publicaciones-web: una publicación completa. Recibe $publication y $more (otras del mismo médico) --}}
@php
    $doctor   = $publication->doctor;
    $author   = \App\Support\PublicationSeo::authorName($publication);
    $cover    = \App\Support\PublicationSeo::cover($publication);
    $video    = \App\Support\PublicationSeo::video($publication);
    $photos   = $publication->media->filter(fn ($m) => ! $m->isVideo())->values();
    $fmt      = fn ($d) => $d->locale('es')->translatedFormat('j M Y');
    $updated  = $publication->content_updated_at;
    $cie10    = $publication->cie10();
    $specialty = $doctor?->specialties?->pluck('name')->first();
@endphp
<article class="max-w-3xl mx-auto px-4 py-10">
    <nav class="text-xs text-slate-500 mb-4"><a href="{{ route('publications.index') }}" class="hover:text-blue-700">← Publicaciones de médicos</a></nav>

    @if($publication->categories->isNotEmpty())
        <div class="flex flex-wrap gap-1.5 mb-3">
            @foreach($publication->categories as $c)
                <a href="{{ route('publications.index', ['category' => $c->slug]) }}" class="text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-full px-2.5 py-0.5">{{ $c->name }}</a>
            @endforeach
        </div>
    @endif

    <h1 class="text-3xl md:text-4xl font-black text-slate-900 leading-tight mb-3">{{ $publication->title }}</h1>

    <p class="text-sm text-slate-500 mb-6">
        @if($doctor && $author !== '')
            Por <a href="{{ route('publications.author', $doctor->slug) }}" class="font-semibold text-slate-700 hover:text-blue-700">{{ $author }}</a>@if($specialty), {{ $specialty }}@endif ·
        @endif
        Publicado el {{ $fmt($publication->published_at) }}@if($updated && $updated->gt($publication->published_at)) · Actualizado el {{ $fmt($updated) }}@endif
    </p>

    @if($video)
        <video controls preload="metadata" @if($cover) poster="{{ $cover->url }}" @endif class="w-full rounded-2xl bg-black mb-6">
            <source src="{{ $video->url }}">
            Tu navegador no puede reproducir este video.
        </video>
    @elseif($cover)
        <img src="{{ $cover->url }}" alt="{{ $publication->title }}" class="w-full rounded-2xl border border-slate-200 mb-6">
    @endif

    <div class="text-slate-700 text-lg leading-relaxed space-y-4">
        @foreach(preg_split('/\R{2,}/', trim($publication->body)) as $para)
            <p>{!! nl2br(e($para)) !!}</p>
        @endforeach
    </div>

    @php $extra = $video ? $photos : $photos->slice(1); @endphp
    @if($extra->isNotEmpty())
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mt-8">
            @foreach($extra as $m)
                <a href="{{ $m->url }}" target="_blank" rel="noopener"><img src="{{ $m->url }}" width="400" height="144" alt="" loading="lazy" class="w-full h-36 object-cover rounded-xl border border-slate-200"></a>
            @endforeach
        </div>
    @endif

    @if($cie10->isNotEmpty())
        <div class="mt-8 flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <span>Temas relacionados (CIE-10):</span>
            @foreach($cie10 as $c)
                <span class="bg-slate-100 text-slate-600 rounded-full px-2 py-0.5" title="{{ $c->description }}">{{ $c->code }} · {{ \Illuminate\Support\Str::limit($c->description, 40) }}</span>
            @endforeach
        </div>
    @endif

    {{-- REVISAR CON ABOGADO: texto del aviso --}}
    <p class="mt-8 text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-xl p-4">
        Este contenido es informativo y lo escribió el profesional que lo firma. No reemplaza una consulta médica ni constituye un diagnóstico o tratamiento. Si tienes síntomas o dudas sobre tu salud, consulta con un médico.
    </p>

    @if($doctor)
        <div class="mt-8 bg-blue-50 border border-blue-100 rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center gap-4">
            <div class="flex-1">
                <p class="font-bold text-slate-800">{{ $author }}</p>
                @if($specialty)<p class="text-sm text-slate-600">{{ $specialty }}</p>@endif
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('partner.public.profile', $doctor->slug) }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl text-sm transition">Agendar cita</a>
                <a href="{{ route('partner.profile.show', $doctor->slug) }}" class="bg-white hover:bg-slate-50 text-blue-700 border border-blue-200 font-bold px-5 py-2.5 rounded-xl text-sm transition">Ver perfil</a>
            </div>
        </div>
    @endif

    @if(isset($more) && $more->isNotEmpty())
        <section class="mt-12">
            <h2 class="text-xl font-black text-slate-800 mb-4">Más de {{ $author !== '' ? $author : 'este médico' }}</h2>
            <div class="grid sm:grid-cols-3 gap-4">
                @foreach($more as $p)
                    @include('public.publications._card', ['p' => $p])
                @endforeach
            </div>
        </section>
    @endif
</article>
