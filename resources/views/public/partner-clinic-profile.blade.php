{{--
Ficha pública de la clínica (Fase C) en /partner-profile/{slug-de-clínica}.
Variables: $clinic, $pc (App\Support\PublicClinicData::build).
--}}
@php
    $star = 'M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z';
    $check = 'M16.704 5.29a1 1 0 010 1.42l-7.5 7.5a1 1 0 01-1.42 0l-3.5-3.5a1 1 0 111.42-1.42l2.79 2.79 6.79-6.79a1 1 0 011.42 0z';
    $isPatient = auth()->check() && auth()->user()->role === 'patient';
    $gallery       = $gallery ?? collect();
    $reviews       = $reviews ?? null;
    $canReview     = $canReview ?? false;
    $reviewSummary = $reviewSummary ?? ['average' => 0, 'count' => 0, 'distribution' => []];
    $teamLabel = $pc['teamCount'] . ' ' . ($pc['teamCount'] === 1 ? 'especialista' : 'especialistas');
@endphp

@push('meta')
    @include('public.profile._styles')
    @include('public.profile._clinic_styles')
    {!! $pc['jsonLd'] !!}
    @if ($pc['preview'])
        <meta name="robots" content="noindex, nofollow">
    @endif
@endpush

<x-guest-layout
    :meta_title="$pc['metaTitle']"
    :meta_description="$pc['metaDescription']"
    :keywords="'citas médicas en línea, ' . $pc['name'] . ', clínica, especialistas, telemedicina'"
    :meta_skip_faq="true"
>

<div class="pf-wrap">
    <main>

        @if ($pc['preview'])
            <div class="pf-banner" role="note">
                <strong>Vista previa.</strong> Esta ficha todavía no es pública: solo la ves tú. Se publica cuando la clínica está activa y tiene al menos {{ \App\Models\Clinic::minListableDoctors() }} médicos aprobados y activos.
            </div>
        @endif

        {{-- ================= CABECERA ================= --}}
        <section class="pf-card pf-hero" aria-labelledby="pf-name">
            @if ($pc['photoUrl'])
                <img class="pf-avatar" src="{{ $pc['photoUrl'] }}" width="120" height="120" decoding="async" alt="Logo de {{ $pc['name'] }}">
            @else
                <div class="pf-avatar pf-avatar--ph" aria-hidden="true">{{ mb_strtoupper(mb_substr($pc['name'], 0, 1)) }}</div>
            @endif

            <div class="pf-hero__body">
                <h1 id="pf-name" class="pf-name">{{ $pc['name'] }}</h1>
                <p class="pf-spec">
                    Clínica en OpenDoctor
                    @if ($pc['specialtyChips']) · {{ implode(', ', array_slice($pc['specialtyChips'], 0, 3)) }}@if (count($pc['specialtyChips']) > 3) y más @endif @endif
                </p>

                <p class="pf-rating">
                    @if ($pc['ratingCount'] > 0)
                        <svg class="pf-star" viewBox="0 0 20 20" aria-hidden="true"><path d="{{ $star }}"/></svg>
                        <strong>{{ number_format($pc['ratingAvg'], 1) }}</strong>
                        <a href="#resenas">{{ $pc['ratingCount'] }} {{ $pc['ratingCount'] === 1 ? 'reseña' : 'reseñas' }}</a>
                    @else
                        <span>Aún sin reseñas</span>
                    @endif
                </p>

                <div class="pf-chips">
                    @if ($pc['teamCount'] > 0)<span class="pf-chip pf-chip--ok">{{ $teamLabel }}</span>@endif
                    @if ($pc['physicalCount'] > 0)<span class="pf-chip">{{ $pc['physicalCount'] }} {{ $pc['physicalCount'] === 1 ? 'sede' : 'sedes' }}</span>@endif
                    @if ($pc['hasVirtual'])<span class="pf-chip pf-chip--sky">Telemedicina</span>@endif
                    @if ($pc['hasPhysical'])<span class="pf-chip pf-chip--sky">Presencial</span>@endif
                    @if ($pc['acceptsOnline'])<span class="pf-chip">Pago en línea</span>@endif
                    @if ($pc['completed'])<span class="pf-chip pf-chip--ok">{{ $pc['completed'] }} consultas completadas</span>@endif
                    @if ($pc['reps'] !== '')<span class="pf-chip">Registro REPS {{ $pc['reps'] }}</span>@endif
                    @include('partner.signature.partials.public-badges-clinic', ['clinic' => $clinic])
                </div>

                <div class="pf-cta">
                    <a class="pf-btn" href="#equipo">{{ $pc['canBook'] ? 'Ver especialistas y agendar' : 'Ver el equipo médico' }}</a>
                    <a class="pf-btn pf-btn--o" href="#contacto">Escribir a la clínica</a>
                </div>
            </div>
        </section>

        <div class="pf-grid">

            {{-- ================= COLUMNA PRINCIPAL ================= --}}
            <div class="pf-stack">

                {{-- Sobre la clínica --}}
                @if ($pc['bio'] !== '' || $pc['years'] > 0 || $pc['languages'] || $pc['nit'] !== '' || $pc['since'])
                    <section class="pf-card" aria-labelledby="h-about">
                        <h2 id="h-about" class="pf-h2">Sobre {{ $pc['name'] }}</h2>

                        @if ($pc['bio'] !== '')
                            @if ($pc['bioShort'])
                                <p class="pf-bio">{{ $pc['bioShort'] }}</p>
                                <details class="pf-more">
                                    <summary>Leer descripción completa</summary>
                                    <p class="pf-bio" style="margin-top:8px">{{ $pc['bio'] }}</p>
                                </details>
                            @else
                                <p class="pf-bio">{{ $pc['bio'] }}</p>
                            @endif
                        @endif

                        <dl class="pf-facts" style="margin-top:16px">
                            @if ($pc['years'] > 0)
                                <div><dt>Trayectoria</dt><dd>{{ $pc['years'] }} {{ $pc['years'] === 1 ? 'año' : 'años' }}</dd></div>
                            @endif
                            @if ($pc['languages'])
                                <div><dt>Idiomas</dt><dd>{{ implode(', ', $pc['languages']) }}</dd></div>
                            @endif
                            @if ($pc['nit'] !== '')
                                <div><dt>NIT</dt><dd>{{ $pc['nit'] }}</dd></div>
                            @endif
                            @if ($pc['reps'] !== '')
                                <div><dt>Código REPS</dt><dd>{{ $pc['reps'] }}</dd></div>
                            @endif
                            @if ($pc['since'])
                                <div><dt>En OpenDoctor desde</dt><dd>{{ $pc['since'] }}</dd></div>
                            @endif
                        </dl>
                    </section>
                @endif

                {{-- Equipo médico --}}
                <section id="equipo" class="pf-card pf-anchor" aria-labelledby="h-team" x-data="{ f: '' }">
                    <h2 id="h-team" class="pf-h2">Equipo médico</h2>

                    @if ($pc['team'])
                        @if (count($pc['specialtyChips']) > 1)
                            <div class="pf-filter" role="group" aria-label="Filtrar por especialidad">
                                <button type="button" @click="f = ''" :aria-pressed="f === ''" aria-pressed="true">Todos</button>
                                @foreach ($pc['specialtyChips'] as $spec)
                                    <button type="button" @click="f = @js($spec)" :aria-pressed="f === @js($spec)" aria-pressed="false">{{ $spec }}</button>
                                @endforeach
                            </div>
                        @endif

                        <div class="pf-team">
                            @foreach ($pc['team'] as $m)
                                <article class="pf-doc" x-show="f === '' || @js($m['specialties']).includes(f)">
                                    <div class="pf-doc__top">
                                        @if ($m['photoUrl'])
                                            <img class="pf-doc__img" src="{{ $m['photoUrl'] }}" width="56" height="56" loading="lazy" decoding="async" alt="Foto de {{ $m['fullName'] }}">
                                        @else
                                            <div class="pf-doc__img pf-doc__img--ph" aria-hidden="true">{{ mb_strtoupper(mb_substr($m['name'], 0, 1)) }}</div>
                                        @endif
                                        <div style="min-width:0">
                                            <h3 class="pf-doc__name"><a href="{{ $m['profileUrl'] }}">{{ $m['fullName'] }}</a></h3>
                                            <p class="pf-doc__spec">{{ $m['specialties'] ? implode(' · ', $m['specialties']) : 'Médico' }}</p>
                                        </div>
                                    </div>

                                    <div class="pf-chips" style="margin:0">
                                        <span class="pf-chip {{ $m['own'] ? 'pf-chip--ok' : '' }}">{{ $m['own'] ? 'Equipo de la clínica' : 'Médico aliado' }}</span>
                                        @if ($m['ratingAvg'] !== null)
                                            <span class="pf-doc__rate"><svg class="pf-star" viewBox="0 0 20 20" aria-hidden="true"><path d="{{ $star }}"/></svg><strong>{{ number_format($m['ratingAvg'], 1) }}</strong> ({{ $m['ratingCount'] }})</span>
                                        @endif
                                    </div>

                                    @if ($m['canBook'] && $m['next']['label'])
                                        <p class="pf-next {{ $m['next']['available'] ? '' : 'pf-next--none' }}">
                                            <span class="pf-dot" aria-hidden="true"></span>
                                            <span>@if ($m['next']['available'])Próxima cita: <strong>{{ $m['next']['label'] }}</strong>@else{{ $m['next']['label'] }}@endif</span>
                                        </p>
                                    @endif

                                    <div class="pf-doc__act">
                                        @if ($m['canBook'])
                                            <a class="pf-btn pf-btn--sm" href="{{ $m['bookUrl'] }}">Agendar cita</a>
                                        @endif
                                        <a class="pf-btn pf-btn--sm pf-btn--o" href="{{ $m['profileUrl'] }}">Ver perfil</a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <p class="pf-muted">El equipo médico de esta clínica se está integrando. Muy pronto podrás ver y agendar con sus especialistas.</p>
                    @endif
                </section>

                {{-- Servicios y precios --}}
                @if ($pc['offers'])
                    <section id="servicios" class="pf-card pf-anchor" aria-labelledby="h-serv">
                        <h2 id="h-serv" class="pf-h2">Servicios y precios</h2>
                        @foreach ($pc['offers'] as $offer)
                            <div class="pf-svc">
                                <div>
                                    <p class="pf-svc__name">{{ $offer['service'] }}</p>
                                    <p class="pf-svc__meta">{{ $offer['mode'] }}@if ($offer['duration']) · {{ $offer['duration'] }} min @endif</p>
                                </div>
                                <div class="pf-svc__act"><span class="pf-svc__price">{{ $offer['priceText'] }}</span></div>
                            </div>
                        @endforeach
                        @if ($pc['offersTotal'] > count($pc['offers']))
                            <p class="pf-note" style="margin-top:12px">Mostramos {{ count($pc['offers']) }} de {{ $pc['offersTotal'] }} servicios. El resto aparece al reservar con cada especialista.</p>
                        @endif
                        <p class="pf-note" style="margin-top:12px">El precio final se confirma al elegir sede y especialista en la reserva.</p>
                    </section>
                @endif

                {{-- Sedes y horarios --}}
                @if ($pc['locations'])
                    <section class="pf-card" aria-labelledby="h-loc">
                        <h2 id="h-loc" class="pf-h2">Dónde y cuándo atiende</h2>
                        @foreach ($pc['locations'] as $loc)
                            <div class="pf-loc">
                                <p class="pf-loc__t">
                                    {{ $loc['type'] === 'virtual' ? 'Telemedicina (videollamada)' : $loc['name'] }}
                                    <span class="pf-chip {{ $loc['type'] === 'virtual' ? 'pf-chip--sky' : '' }}">{{ $loc['type'] === 'virtual' ? 'Online' : 'Presencial' }}</span>
                                </p>
                                @if ($loc['type'] === 'virtual')
                                    <p>Atención por videollamada, desde donde estés. Recibirás el acceso a la sala al reservar.</p>
                                @else
                                    @if ($loc['address'] !== '')<p>{{ $loc['address'] }}{{ $loc['city'] ? ', ' . $loc['city'] : '' }}</p>@endif
                                    @if ($loc['doctors'] > 0)<p>{{ $loc['doctors'] }} {{ $loc['doctors'] === 1 ? 'especialista atiende' : 'especialistas atienden' }} en esta sede.</p>@endif
                                    @if ($loc['schedule'])
                                        <p style="margin-bottom:0">Horario en que hay especialistas atendiendo:</p>
                                        <ul class="pf-sch" aria-label="Horarios">
                                            @foreach ($loc['schedule'] as $line)
                                                <li><b>{{ $line['days'] }}</b><span>{{ $line['hours'] }}</span></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if ($loc['mapUrl'])
                                        <div class="pf-cta" style="margin-top:12px">
                                            <a class="pf-btn pf-btn--sm pf-btn--o" href="{{ $loc['mapUrl'] }}" target="_blank" rel="noopener noreferrer">Cómo llegar</a>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        @endforeach
                    </section>
                @endif

                {{-- Información declarada por la clínica --}}
                @if ($pc['insurances'] || $pc['social'])
                    <section class="pf-card" aria-labelledby="h-decl">
                        <h2 id="h-decl" class="pf-h2">Más sobre la clínica</h2>
                        <p class="pf-note">Información declarada por la clínica.</p>

                        @if ($pc['insurances'])
                            <h3 class="pf-h3" style="margin-top:0">Seguros y EPS</h3>
                            <ul class="pf-tags">
                                @foreach ($pc['insurances'] as $ins)
                                    <li class="pf-chip">{{ $ins }}</li>
                                @endforeach
                            </ul>
                            <p class="pf-note" style="margin-top:8px">Confirma la cobertura de tu plan antes de reservar.</p>
                        @endif

                        @if ($pc['social'])
                            <h3 class="pf-h3">Sitio web y redes</h3>
                            <ul class="pf-links">
                                @foreach ($pc['social'] as $link)
                                    <li><a href="{{ $link['url'] }}" target="_blank" rel="nofollow noopener noreferrer">{{ $link['label'] }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endif

                {{-- Galería --}}
                @if ($gallery->isNotEmpty())
                    @include('public.profile._clinic_gallery')
                @endif

                {{-- Preguntas frecuentes --}}
                @if ($pc['faqs'])
                    <section class="pf-card" aria-labelledby="h-faq">
                        <h2 id="h-faq" class="pf-h2">Preguntas frecuentes</h2>
                        @foreach ($pc['faqs'] as $faq)
                            <details class="pf-faq">
                                <summary>{{ $faq['q'] }}</summary>
                                <p>{{ $faq['a'] }}</p>
                            </details>
                        @endforeach
                    </section>
                @endif

                {{-- Reseñas --}}
                @include('public.profile._clinic_reviews')

                {{-- Contacto --}}
                <section id="contacto" class="pf-card pf-anchor" aria-labelledby="h-contact">
                    <h2 id="h-contact" class="pf-h2">Escribe a la clínica</h2>
                    <p class="pf-muted" style="margin:0 0 12px">¿Tienes una duda antes de reservar? Escríbele a la clínica; tu mensaje es privado.</p>

                    @auth
                        @if ($isPatient)
                            <div x-data="{ open: false }">
                                <button type="button" class="pf-btn" @click="open = true">Enviar mensaje</button>
                                <div class="pf-modal" x-show="open" x-transition style="display:none" role="dialog" aria-modal="true" aria-label="Enviar mensaje a {{ $pc['name'] }}">
                                    <div class="pf-modal__box" @click.outside="open = false">
                                        <h3 class="pf-h2" style="margin-bottom:4px">Enviar mensaje a {{ $pc['name'] }}</h3>
                                        <p class="pf-note">Tu mensaje es privado y confidencial.</p>
                                        <form action="{{ route('chat.start') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="clinic_id" value="{{ $clinic->id }}">
                                            <label for="pf-clinic-msg" class="pf-note" style="display:block">Tu consulta</label>
                                            <textarea id="pf-clinic-msg" name="body" required rows="4" class="pf-ta" placeholder="Escribe tu consulta..."></textarea>
                                            <div class="pf-cta">
                                                <button type="button" class="pf-btn pf-btn--o" @click="open = false">Cancelar</button>
                                                <button type="submit" class="pf-btn">Enviar</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @else
                            <p class="pf-note">Los mensajes a la clínica los envían las cuentas de pacientes.</p>
                        @endif
                    @else
                        <a class="pf-btn" href="{{ route('login') }}">Inicia sesión para enviar un mensaje</a>
                    @endauth
                </section>

                {{-- Banda para clínicas (solo visitantes sin sesión) --}}
                @guest
                    <section class="pf-card pf-recruit" aria-labelledby="h-rec">
                        <h2 id="h-rec" class="pf-h2">¿Tienes una clínica o centro médico?</h2>
                        <p>Muestra a tu equipo médico, tus sedes y tus precios, y recibe reservas en línea de pacientes que ya te están buscando. Suma telemedicina desde el primer día.</p>
                        <a class="pf-btn pf-btn--w" href="{{ route('clinic.register') }}">Registrar mi clínica</a>
                    </section>
                @endguest
            </div>

            {{-- ================= COLUMNA LATERAL ================= --}}
            <aside class="pf-aside pf-stack" aria-label="Reserva y condiciones">
                <div class="pf-card pf-aside-book">
                    @if ($pc['fromPriceText'])
                        <p class="pf-price"><small>Consulta desde</small>{{ $pc['fromPriceText'] }}</p>
                    @endif
                    {{-- latam-fase3b --}}
                    @php $foreignCountry = \App\Support\CountryDisplay::foreignFor($clinic); @endphp
                    @if ($foreignCountry)
                        <p class="pf-note" style="margin-top:8px">Atiende desde {{ $foreignCountry['name'] }}. Los precios están en {{ $foreignCountry['currency'] }}.</p>
                    @endif
                    @if ($pc['teamCount'] > 0)
                        <p class="pf-muted" style="margin:8px 0 0">{{ $teamLabel }} para elegir</p>
                    @endif
                    <div class="pf-cta"><a class="pf-btn" style="width:100%" href="#equipo">{{ $pc['canBook'] ? 'Elegir especialista' : 'Ver el equipo' }}</a></div>
                </div>

                <div class="pf-card">
                    <h2 class="pf-h2">Reserva con tranquilidad</h2>
                    <ul class="pf-trust">
                        @if ($pc['canBook'])
                            <li><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="{{ $check }}"/></svg>Reserva en línea, sin llamadas ni filas.</li>
                            <li><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="{{ $check }}"/></svg>Confirmación por correo y recordatorios por correo y SMS.</li>
                        @endif
                        <li><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="{{ $check }}"/></svg>Reseñas solo de pacientes con una cita completada.</li>
                        @foreach ($pc['conditions'] as $condition)
                            <li><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="{{ $check }}"/></svg>{{ $condition }}</li>
                        @endforeach
                    </ul>
                </div>
            </aside>
        </div>
    </main>
</div>

{{-- Barra fija (solo móvil) --}}
<div class="pf-bookbar" role="region" aria-label="Elegir especialista">
    <div class="pf-bookbar__p">
        @if ($pc['fromPriceText'])
            <span>Desde</span><strong>{{ $pc['fromPriceText'] }}</strong>
        @else
            <strong>{{ $pc['name'] }}</strong>
        @endif
    </div>
    <a class="pf-btn" href="#equipo">{{ $pc['canBook'] ? 'Ver especialistas' : 'Ver el equipo' }}</a>
</div>

</x-guest-layout>
