{{-- Reseñas de la clínica (Fase D). Variables: $clinic, $reviews (paginador o null), $reviewSummary, $canReview. --}}
@php
    $star = 'M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z';
    $sum  = $reviewSummary ?? ['average' => 0, 'count' => 0, 'distribution' => []];
@endphp
<section id="resenas" class="pf-card pf-anchor" aria-labelledby="h-rev">
    <h2 id="h-rev" class="pf-h2">Opiniones de pacientes</h2>
    <p class="pf-note">Solo pueden opinar los pacientes que completaron una cita en esta clínica a través de OpenDoctor. Puedes reportar una reseña inapropiada.</p>

    @if (($sum['count'] ?? 0) > 0)
        <p class="pf-sum">
            <svg class="pf-star" viewBox="0 0 20 20" aria-hidden="true"><path d="{{ $star }}"/></svg>
            <strong>{{ number_format($sum['average'], 1) }}</strong>
            <span>({{ $sum['count'] }} {{ $sum['count'] === 1 ? 'reseña' : 'reseñas' }})</span>
        </p>
        <div class="pf-dist" aria-label="Distribución de calificaciones">
            @foreach ($sum['distribution'] as $stars => $total)
                @php $pct = round($total / $sum['count'] * 100); @endphp
                <div>
                    <span>{{ $stars }}</span>
                    <svg class="pf-star" style="width:12px;height:12px" viewBox="0 0 20 20" aria-hidden="true"><path d="{{ $star }}"/></svg>
                    <i><b style="width: {{ $pct }}%"></b></i>
                    <span>{{ $total }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @if (session('success'))
        <p class="pf-msg pf-msg--ok" role="status">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p class="pf-msg pf-msg--err" role="alert">{{ session('error') }}</p>
    @endif
    @if (isset($errors) && $errors->any())
        <div class="pf-msg pf-msg--err" role="alert">
            @foreach ($errors->all() as $error)<p style="margin:0">{{ $error }}</p>@endforeach
        </div>
    @endif

    {{-- Formulario / avisos según el estado del usuario --}}
    @guest
        <p class="pf-msg pf-msg--info"><a href="{{ route('login') }}" style="color:#0369a1;font-weight:700;text-decoration:underline">Inicia sesión</a> como paciente para dejar una reseña sobre esta clínica.</p>
    @else
        @if (auth()->user()->role !== 'patient')
            <p class="pf-msg pf-msg--info">Solo los pacientes con una cita completada pueden dejar reseñas.</p>
        @elseif ($canReview ?? false)
            <form method="POST" action="{{ route('reviews.store') }}" class="pf-form"
                  x-data="{ rating: {{ (int) old('rating', 0) }}, hover: 0, comment: @js(old('comment', '')), submitting: false }"
                  @submit="submitting = true">
                @csrf
                <input type="hidden" name="reviewable_type" value="clinic">
                <input type="hidden" name="reviewable_id" value="{{ $clinic->id }}">
                <input type="hidden" name="rating" :value="rating">

                <p style="margin:0 0 6px;font-weight:700;font-size:.9rem;color:#0f172a" id="pf-rate-q">¿Cómo fue tu experiencia?</p>
                <div role="group" aria-labelledby="pf-rate-q" style="display:flex;gap:2px" @mouseleave="hover = 0">
                    @foreach (range(1, 5) as $i)
                        <button type="button" class="pf-sbtn" :class="(hover || rating) >= {{ $i }} ? 'is-on' : ''"
                                @click="rating = {{ $i }}" @mouseenter="hover = {{ $i }}"
                                :aria-pressed="rating === {{ $i }}" aria-pressed="false"
                                aria-label="{{ $i }} {{ $i === 1 ? 'estrella' : 'estrellas' }}">
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="{{ $star }}"/></svg>
                        </button>
                    @endforeach
                </div>

                <label for="pf-review-comment">Comentario (opcional)</label>
                <textarea id="pf-review-comment" name="comment" x-model="comment" maxlength="500" rows="3" class="pf-ta"
                          placeholder="Cuéntale a otros pacientes cómo fue tu atención..."></textarea>
                <p class="pf-count"><span x-text="comment.length">0</span>/500</p>

                <div class="pf-cta">
                    <button type="submit" class="pf-btn" :disabled="rating === 0 || submitting"><span x-text="submitting ? 'Publicando...' : 'Publicar reseña'">Publicar reseña</span></button>
                </div>
            </form>
        @else
            <p class="pf-msg pf-msg--info">Podrás dejar tu reseña una vez completes una cita en esta clínica.</p>
        @endif
    @endguest

    {{-- Listado --}}
    @if ($reviews)
        @forelse ($reviews as $review)
            <article class="pf-rev">
                <div class="pf-rev__top">
                    <div class="pf-rev__who">
                        <div class="pf-rev__av" aria-hidden="true">{{ mb_substr($review->author_name, 0, 1) }}</div>
                        <p>{{ $review->author_name }}<small>{{ $review->created_at?->locale('es')->translatedFormat('d M Y') }} · Paciente verificado</small></p>
                    </div>
                    <span aria-label="{{ (int) $review->rating }} de 5 estrellas" style="white-space:nowrap">
                        @for ($i = 1; $i <= 5; $i++)
                            <svg class="pf-star" style="display:inline;{{ $i <= (int) $review->rating ? '' : 'opacity:.25' }}" viewBox="0 0 20 20" aria-hidden="true"><path d="{{ $star }}"/></svg>
                        @endfor
                    </span>
                </div>
                @if (trim((string) $review->comment) !== '')
                    <p>{{ $review->comment }}</p>
                @endif
                @include('public.partials.review-report', ['review' => $review])
            </article>
        @empty
            <p class="pf-muted">Todavía no hay opiniones. Las primeras llegarán cuando los pacientes completen sus citas.</p>
        @endforelse

        @if ($reviews->hasPages())
            <div style="margin-top:16px">{{ $reviews->links() }}</div>
        @endif
    @else
        <p class="pf-muted">No pudimos cargar las opiniones en este momento. Intenta de nuevo en unos minutos.</p>
    @endif
</section>
