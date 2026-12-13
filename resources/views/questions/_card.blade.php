{{-- Tarjeta de una pregunta respondida. Recibe $q (con specialty y published_answers_count). --}}
<a href="{{ route('questions.show', $q->slug) }}" class="block rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:shadow-md">
    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
        @if ($q->specialty)<span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-bold text-blue-700">{{ $q->specialty->name }}</span>@endif
        <span>{{ $q->published_answers_count }} {{ $q->published_answers_count === 1 ? 'respuesta' : 'respuestas' }}</span>
    </div>
    <h3 class="mt-2 text-base font-bold leading-snug text-slate-900">{{ \App\Support\QuestionSeo::title($q) }}</h3>
    <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ \App\Support\QuestionSeo::excerpt((string) $q->body, 200) }}</p>
    <p class="mt-3 flex items-center gap-1 text-sm font-semibold text-blue-700">Leer la respuesta <x-ui-icon name="arrow-right" class="h-4 w-4" /></p>
</a>
