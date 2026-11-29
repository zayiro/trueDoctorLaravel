{{-- Bloque conservado tal cual de la ficha anterior (Fase B). --}}
<section id="resenas" class="bg-white p-6 sm:p-8 max-w-4xl mx-auto my-6 font-sans scroll-mt-24">

                    {{-- Encabezado: promedio + total --}}
                    <div class="flex items-center gap-2 mb-6">
                        <h2 class="text-lg font-bold text-slate-900 tracking-tight">Reseñas de pacientes</h2>
                        <div class="flex items-center gap-1.5 text-sm font-medium text-slate-500">
                            <svg class="w-4 h-4 text-amber-400 fill-current" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z"/>
                            </svg>
                            <span class="text-slate-900 font-semibold">{{ number_format($reviewSummary['average'], 1) }}</span>
                            <span>({{ $reviewSummary['count'] }} {{ Str::plural('reseña', $reviewSummary['count']) }})</span>
                        </div>
                    </div>

                    {{-- Distribución por estrellas --}}
                    @if ($reviewSummary['count'] > 0)
                        <div class="space-y-1.5 mb-6">
                            @foreach ($reviewSummary['distribution'] as $stars => $total)
                                @php $pct = round($total / $reviewSummary['count'] * 100); @endphp
                                <div class="flex items-center gap-2 text-xs text-slate-500">
                                    <span class="w-3 text-right">{{ $stars }}</span>
                                    <svg class="w-3 h-3 text-amber-400 fill-current" viewBox="0 0 20 20" aria-hidden="true">
                                        <path d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z"/>
                                    </svg>
                                    <div class="flex-1 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full bg-amber-400 rounded-full" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <span class="w-6 text-right">{{ $total }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Mensajes --}}
                    @if (session('success'))
                        <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 text-sm rounded-xl px-4 py-3 mb-6">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="bg-rose-50 border border-rose-100 text-rose-700 text-sm rounded-xl px-4 py-3 mb-6">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="bg-rose-50 border border-rose-100 text-rose-700 text-sm rounded-xl px-4 py-3 mb-6 space-y-1">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    {{-- Formulario / avisos según el estado del usuario --}}
                    @guest
                        <div class="bg-slate-50 border border-slate-100 rounded-xl px-4 py-3.5 text-sm text-slate-600 mb-6 leading-relaxed">
                            <a href="{{ route('login') }}" class="font-semibold text-sky-600 hover:text-sky-700 underline">Inicia sesión</a>
                            como paciente para dejar una reseña sobre este profesional.
                        </div>
                    @else
                        @if (auth()->user()->role !== 'patient')
                            <div class="bg-slate-50 border border-slate-100 rounded-xl px-4 py-3.5 text-sm text-slate-600 mb-6 leading-relaxed">
                                Solo los pacientes con una cita completada pueden dejar reseñas.
                            </div>
                        @elseif ($canReview)
                            <form method="POST"
                                action="{{ route('reviews.store') }}"
                                x-data="{ rating: {{ (int) old('rating', 0) }}, hover: 0, comment: @js(old('comment', '')), submitting: false }"
                                @submit="submitting = true"
                                class="bg-slate-50/60 border border-slate-100 rounded-2xl p-5 mb-6 space-y-4">
                                @csrf
                                <input type="hidden" name="reviewable_type" value="doctor">
                                <input type="hidden" name="reviewable_id" value="{{ $doctor->id }}">
                                <input type="hidden" name="rating" :value="rating">

                                <div>
                                    <p class="text-sm font-semibold text-slate-800 mb-2">¿Cómo fue tu experiencia?</p>
                                    <div class="flex items-center gap-1" @mouseleave="hover = 0">
                                        @foreach (range(1, 5) as $i)
                                            <button type="button"
                                                    @click="rating = {{ $i }}"
                                                    @mouseenter="hover = {{ $i }}"
                                                    class="p-0.5 focus:outline-none focus:ring-2 focus:ring-sky-500 rounded"
                                                    aria-label="{{ $i }} {{ $i === 1 ? 'estrella' : 'estrellas' }}">
                                                <svg class="w-7 h-7 fill-current transition-colors"
                                                    :class="(hover || rating) >= {{ $i }} ? 'text-amber-400' : 'text-slate-200'"
                                                    viewBox="0 0 20 20" aria-hidden="true">
                                                    <path d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z"/>
                                                </svg>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <div>
                                    <label for="review_comment" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">
                                        Comentario <span class="text-slate-400 font-normal lowercase">(opcional)</span>
                                    </label>
                                    <textarea id="review_comment" name="comment" x-model="comment" maxlength="500" rows="3"
                                            placeholder="Cuéntale a otros pacientes cómo fue tu consulta..."
                                            class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent placeholder:text-slate-400 resize-none"></textarea>
                                    <div class="text-right text-slate-400 text-xs mt-1"><span x-text="comment.length"></span>/500</div>
                                </div>

                                <button type="submit" :disabled="rating === 0 || submitting"
                                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-xl transition-all text-sm shadow-md shadow-blue-600/15 disabled:opacity-50 disabled:cursor-not-allowed">
                                    <span x-text="submitting ? 'Publicando...' : 'Publicar reseña'"></span>
                                </button>
                            </form>
                        @else
                            <div class="bg-slate-50 border border-slate-100 rounded-xl px-4 py-3.5 text-sm text-slate-600 mb-6 leading-relaxed">
                                Podrás dejar tu reseña una vez completes una cita con este profesional.
                            </div>
                        @endif
                    @endguest

                    {{-- Listado --}}
                    @forelse ($reviews as $review)
                        <article class="py-4 border-t border-slate-100 first:border-t-0">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-sky-50 text-sky-600 flex items-center justify-center text-sm font-bold uppercase select-none">
                                        {{ mb_substr($review->author_name, 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">{{ $review->author_name }}</p>
                                        <p class="text-xs text-slate-400">{{ $review->created_at->translatedFormat('d M Y') }} · Paciente verificado</p>
                                    </div>
                                </div>
                                <x-review-stars :rating="$review->rating" />
                            </div>

                            @if ($review->comment)
                                <p class="mt-3 text-sm text-slate-600 leading-relaxed whitespace-pre-line">{{ $review->comment }}</p>
                            @endif
                            @include('public.partials.review-report', ['review' => $review])
                        </article>
                    @empty
                        <div class="border border-dashed border-slate-200 rounded-2xl p-10 text-center flex flex-col items-center justify-center bg-white">
                            <div class="bg-slate-50 rounded-full p-4 text-slate-400 mb-4 flex items-center justify-center shadow-inner">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 20.25c4.97 0 9-3.694 9-8.25s-4.03-8.25-9-8.25S3 7.444 3 12c0 2.104.859 4.023 2.273 5.48.432.447.74 1.04.586 1.641l-.318 2.396 2.396-.318a2.25 2.25 0 011.508.473A8.966 8.966 0 0012 20.25z" />
                                </svg>
                            </div>
                            <h4 class="text-base font-bold text-slate-900 tracking-tight mb-2">Aún no hay reseñas públicas</h4>
                            <p class="text-sm text-slate-500 max-w-md mx-auto leading-normal">Los pacientes podrán dejar reseñas una vez completen una cita con el profesional.</p>
                        </div>
                    @endforelse

                    @if ($reviews->hasPages())
                        <div class="mt-6">{{ $reviews->links() }}</div>
                    @endif
                </section>
