{{-- Preguntas respondidas recientemente (debajo del formulario). Recibe $recent (colección). --}}
@if (!empty($recent) && $recent->isNotEmpty())
    <section class="mt-12" aria-labelledby="recent-title">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
            <h2 id="recent-title" class="text-xl font-black text-slate-900">Preguntas respondidas por nuestros médicos</h2>
            <a href="{{ route('questions.answered') }}" class="text-sm font-semibold text-blue-700 underline">Ver todas</a>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($recent as $q)
                @include('questions._card', ['q' => $q])
            @endforeach
        </div>
    </section>
@endif
