{{-- Una pregunta respondida. Recibe $question, $answers (QuestionPresenter), $related, $emergency --}}
@php
    $title = \App\Support\QuestionSeo::title($question);
    $url   = route('questions.show', $question->slug);
    $spec  = $question->specialty;
@endphp
<x-guest-layout
    :meta_title="$title . ' | ' . config('app.name')"
    :meta_description="\App\Support\QuestionSeo::description($question, $answers)"
    :meta_canonical="$url">
    @push('meta')
        {!! \App\Support\QuestionSeo::jsonLd($question, $answers, $url) !!}
    @endpush

    <main class="bg-gradient-to-b from-slate-50 to-white">
        <div class="mx-auto max-w-3xl px-4 py-10 sm:py-14">
            <nav class="mb-4 text-xs text-slate-500" aria-label="Ruta">
                <a href="{{ url('/') }}" class="hover:text-blue-700">Inicio</a> ›
                <a href="{{ route('questions.answered') }}" class="hover:text-blue-700">Preguntas respondidas</a>
                @if ($spec) › <a href="{{ route('questions.answered', ['specialty' => $spec->slug]) }}" class="hover:text-blue-700">{{ $spec->name }}</a>@endif
            </nav>

            @if ($spec)<p class="mb-2"><span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-bold text-blue-700">{{ $spec->name }}</span></p>@endif
            <h1 class="text-2xl font-black leading-tight text-slate-900 sm:text-3xl">{{ $title }}</h1>

            <div class="mt-5 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
                <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $question->body }}</p>
                <p class="mt-3 text-xs text-slate-400">Pregunta de un paciente · {{ ($question->verified_at ?? $question->created_at)?->timezone('America/Bogota')->locale('es')->translatedFormat('j \d\e F \d\e Y') }}</p>
            </div>

            <h2 class="mb-3 mt-8 text-lg font-bold text-slate-900">{{ count($answers) === 1 ? 'Respuesta del médico' : count($answers) . ' respuestas de médicos' }}</h2>
            <div class="space-y-4">
                @foreach ($answers as $answer)
                    <div id="respuesta-{{ $answer['id'] }}">@include('questions._answer', ['answer' => $answer])</div>
                @endforeach
            </div>

            <div class="mt-6 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="note">
                <x-ui-icon name="exclamation-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                {{-- REVISAR CON ABOGADO --}}
                <p>Esta información es orientativa y no reemplaza una consulta médica ni confirma un diagnóstico. Si tienes una emergencia, llama {{ $emergency }} o acude a urgencias.</p>
            </div>

            <div class="mt-8 rounded-3xl border border-slate-100 bg-white p-6 text-center shadow-sm">
                <p class="text-lg font-black text-slate-900">¿Tienes una duda parecida?</p>
                <p class="mt-1 text-sm text-slate-600">Pregunta a un especialista verificado, o reserva una consulta.</p>
                <div class="mt-4 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('questions.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-md transition hover:bg-blue-700"><x-ui-icon name="chat" class="h-4 w-4" /> Hacer mi pregunta</a>
                    <a href="{{ $spec ? url('/search?specialty=' . $spec->slug) : url('/search') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Buscar {{ $spec ? 'un especialista en ' . $spec->name : 'un especialista' }}</a>
                </div>
            </div>

            @if ($related->isNotEmpty())
                <section class="mt-10" aria-labelledby="related-title">
                    <h2 id="related-title" class="mb-3 text-lg font-bold text-slate-900">Otras preguntas{{ $spec ? ' de ' . $spec->name : '' }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($related as $q)@include('questions._card', ['q' => $q])@endforeach
                    </div>
                </section>
            @endif
        </div>
    </main>
</x-guest-layout>
