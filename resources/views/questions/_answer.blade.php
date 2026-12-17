{{-- Tarjeta de una respuesta. Datos de App\Services\Questions\QuestionPresenter (una sola fuente). --}}
<article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
    <div class="flex items-center gap-3">
        @if (!empty($answer['photo']))
            <img src="{{ $answer['photo'] }}" width="48" height="48" alt="{{ $answer['name'] }}" class="h-12 w-12 rounded-full object-cover" loading="lazy">
        @else
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-600"><x-ui-icon name="shield-check" class="h-6 w-6" /></span>
        @endif
        <div class="min-w-0">
            @if (!empty($answer['profile_url']))
                <a href="{{ $answer['profile_url'] }}" class="font-bold text-slate-900 hover:text-blue-700">{{ $answer['name'] }}</a>
            @else
                <p class="font-bold text-slate-900">{{ $answer['name'] }}</p>
            @endif
            @if (!empty($answer['specialty']))<p class="text-xs text-slate-500">{{ $answer['specialty'] }}</p>@endif
            @if (!empty($answer['rating']))
                <p class="mt-0.5 flex items-center gap-1 text-xs text-slate-500"><x-review-stars :rating="$answer['rating']" /> {{ $answer['rating'] }} ({{ $answer['reviews'] }})</p>
            @endif
        </div>
    </div>
    <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $answer['body'] }}</p>
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-slate-400">{{ $answer['published_at']?->timezone('America/Bogota')->locale('es')->translatedFormat('j \d\e F \d\e Y') }}@if (!empty($answer['edited_at'])) · editada @endif</p>
        @if (!empty($answer['book_url']))
            <a href="{{ $answer['book_url'] }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2 text-sm font-semibold text-white shadow-md transition hover:bg-blue-700">
                <x-ui-icon name="clock" class="h-4 w-4" /> Reservar cita
            </a>
        @endif
    </div>
</article>
