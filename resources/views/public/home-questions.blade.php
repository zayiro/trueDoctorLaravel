{{-- preguntas-home: sección «Pregúntale a un médico» de la home. Solo con la sección de preguntas encendida; si algo falla no dibuja nada. --}}
@php
    $hqOn = false; $hqRecent = collect();
    try {
        $hqOn = \Illuminate\Support\Facades\Route::has('questions.index') && \App\Services\Questions\QuestionSettings::enabled();
        if ($hqOn) { $hqRecent = app(\App\Services\Questions\QuestionCatalog::class)->latest(); }
    } catch (\Throwable $e) { $hqOn = false; }
@endphp
@if ($hqOn)
    <section class="py-16 sm:py-24 px-4 bg-gray-50" aria-labelledby="home-questions-title">
        <div class="mx-auto max-w-7xl">
            <div class="mx-auto max-w-5xl text-center">
                <span class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                    <x-ui-icon name="chat" class="h-8 w-8" />
                </span>
                <h2 id="home-questions-title" class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-slate-900 tracking-tight leading-tight">¿Tienes una duda de salud? Pregúntale a un médico</h2>
                <p class="mt-5 text-base md:text-xl text-slate-600 max-w-2xl mx-auto leading-relaxed">Escribe tu pregunta, elige la especialidad y un médico verificado de <span class="text-lg font-black text-slate-900 tracking-tight">
                    Open<span class="text-indigo-600">Doctor</span><span class="text-emerald-700">Online</span></span> te responde. Es gratis y no tienes que crear una cuenta.</p>
                <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4">
                    <a href="{{ route('questions.index') }}" class="group w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-8 py-4 text-base font-semibold text-white shadow-md shadow-blue-600/15 transition-all duration-200 hover:bg-blue-700">
                        Hacer una pregunta
                        <x-ui-icon name="arrow-right" class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1" />
                    </a>
                    @if ($hqRecent->isNotEmpty())
                        <a href="{{ route('questions.answered') }}" class="text-base font-semibold text-blue-700 underline">Ver preguntas respondidas</a>
                    @endif
                </div>
            </div>
            @if ($hqRecent->isNotEmpty())
                <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($hqRecent as $q)
                        @include('questions._card', ['q' => $q])
                    @endforeach
                </div>
            @endif
            <p class="mx-auto mt-10 max-w-2xl text-center text-sm text-slate-500">La información es orientativa: no reemplaza una consulta médica ni confirma diagnósticos. En una urgencia, acude de inmediato a un servicio de urgencias.</p>
        </div>
    </section>
@endif