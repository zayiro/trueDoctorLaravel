{{-- Listado público de preguntas respondidas. Recibe $questions (paginador), $specialties, $current (slug o null), $noindex, $emergency --}}
@php
    $title = 'Preguntas respondidas por médicos | ' . config('app.name');
    $desc  = 'Dudas de salud de pacientes respondidas por médicos especialistas verificados. Lee las respuestas o haz tu propia pregunta.';
@endphp
<x-guest-layout :meta_title="$title" :meta_description="$desc" :meta_robots="$noindex ? 'noindex,follow' : 'index,follow'" :meta_canonical="route('questions.answered')">
    @push('meta')
        {!! \App\Support\QuestionSeo::listingJsonLd($questions) !!}
    @endpush

    <main class="bg-gradient-to-b from-slate-50 to-white">
        <div class="mx-auto max-w-5xl px-4 py-10 sm:py-14">
            <header class="mb-6">
                <h1 class="text-3xl font-black leading-tight text-slate-900 sm:text-4xl">Preguntas respondidas por médicos</h1>
                <p class="mt-3 text-lg text-slate-600">{{ $desc }}</p>
                <a href="{{ route('questions.index') }}" class="mt-4 inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-md transition hover:bg-blue-700">
                    <x-ui-icon name="chat" class="h-4 w-4" /> Hacer mi pregunta
                </a>
            </header>

            @if ($specialties->isNotEmpty())
                <div class="mb-6 flex flex-wrap gap-2">
                    <a href="{{ route('questions.answered') }}" class="rounded-full border px-3.5 py-1.5 text-sm font-semibold {{ ! $current ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">Todas</a>
                    @foreach ($specialties as $s)
                        <a href="{{ route('questions.answered', ['specialty' => $s->slug]) }}" class="rounded-full border px-3.5 py-1.5 text-sm font-semibold {{ $current === $s->slug ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">{{ $s->name }}</a>
                    @endforeach
                </div>
            @endif

            @if ($questions->isEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-600">
                    <p class="font-bold">{{ $current ? 'Todavía no hay preguntas respondidas en esta especialidad.' : 'Muy pronto verás aquí las preguntas que responden nuestros médicos.' }}</p>
                    <p class="mt-1 text-sm">Mientras tanto, puedes <a href="{{ route('questions.index') }}" class="font-semibold text-blue-700 underline">hacer tu pregunta</a> o <a href="{{ url('/search') }}" class="font-semibold text-blue-700 underline">buscar un especialista</a>.</p>
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($questions as $q)
                        @include('questions._card', ['q' => $q])
                    @endforeach
                </div>
                <div class="mt-8">{{ $questions->links() }}</div>
            @endif

            <p class="mt-10 text-xs text-slate-500">Las respuestas son informativas: no reemplazan una consulta médica ni confirman diagnósticos. Ante una emergencia llama {{ $emergency }} o acude a urgencias.</p>
        </div>
    </main>
</x-guest-layout>
