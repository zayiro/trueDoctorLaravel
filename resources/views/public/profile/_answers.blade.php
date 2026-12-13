{{-- preguntas-ficha: respuestas recientes del médico a preguntas de pacientes. Recibe $doctor (y $pp, si existe). Sin respuestas visibles no dibuja nada. --}}
@php
    $qaList = app(\App\Services\Questions\QuestionProfileAnswers::class)->latestFor($doctor);
    $qaName = trim((string) ($pp['fullName'] ?? $doctor->user?->name ?? ''));
    $qaSpec = $doctor->specialties->first();
@endphp
@if($qaList->isNotEmpty())
    <section class="pf-card" aria-labelledby="h-qa">
        <h2 id="h-qa" class="pf-h2">Respuestas{{ $qaName !== '' ? ' de ' . $qaName : '' }} a preguntas de pacientes</h2>
        <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:16px">
            @foreach($qaList as $a)
                @php $q = $a->question; @endphp
                <li>
                    <p style="margin:0 0 2px;font-size:.75rem;color:#64748b">
                        @if($q->specialty){{ $q->specialty->name }} · @endif{{ $a->published_at?->locale('es')->translatedFormat('j M Y') }}
                    </p>
                    <h3 style="margin:0 0 4px;font-size:.98rem;font-weight:700;line-height:1.3">
                        <a href="{{ route('questions.show', $q->slug) }}" style="color:#0f172a;text-decoration:none">{{ \App\Support\QuestionSeo::title($q) }}</a>
                    </h3>
                    <p style="margin:0;font-size:.88rem;color:#475569">{{ \App\Support\QuestionSeo::excerpt((string) $a->body, 180) }}</p>
                </li>
            @endforeach
        </ul>
        <p style="margin:16px 0 0">
            <a class="pf-btn pf-btn--o pf-btn--sm" href="{{ $qaSpec ? route('questions.answered', ['specialty' => $qaSpec->slug]) : route('questions.answered') }}">Ver más preguntas respondidas</a>
        </p>
    </section>
@endif
