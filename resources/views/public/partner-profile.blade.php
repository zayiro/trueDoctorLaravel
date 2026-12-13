{{--
Ficha pública del médico (Fase B).
Variables: $doctor, $pp (App\Support\PublicProfileData::build), $reviews, $reviewSummary, $canReview, $clinicAddresses.
Los bloques de reseñas, galería y contacto viven en public/profile/_reviews, _gallery y _contact
(se conservaron tal cual estaban; solo cambió dónde se incluyen).
--}}
@php
    $star = 'M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z';
    $check = 'M16.704 5.29a1 1 0 010 1.42l-7.5 7.5a1 1 0 01-1.42 0l-3.5-3.5a1 1 0 111.42-1.42l2.79 2.79 6.79-6.79a1 1 0 011.42 0z';
    $ctaUrl   = $pp['canBook'] ? $pp['bookUrl'] : '#contacto';
    $ctaLabel = $pp['canBook'] ? 'Agendar cita' : 'Escribir al médico';
@endphp

@push('meta')
    @include('public.profile._styles')
    {!! $pp['jsonLd'] !!}
@endpush

<x-guest-layout
    :meta_title="$pp['metaTitle']"
    :meta_description="$pp['metaDescription']"
    :keywords="'citas médicas en línea, ' . $pp['fullName'] . ', ' . $pp['primary'] . ', telemedicina, consulta médica'"
    :meta_skip_faq="true"
>

<div class="pf-wrap">
    <main>

        {{-- ================= CABECERA ================= --}}
        <section class="pf-card pf-hero" aria-labelledby="pf-name">
            @if ($pp['photoUrl'])
                <img class="pf-avatar" src="{{ $pp['photoUrl'] }}" width="120" height="120" decoding="async"
                     alt="Foto de {{ $pp['fullName'] }}">
            @else
                <div class="pf-avatar pf-avatar--ph" aria-hidden="true">{{ mb_strtoupper(mb_substr($pp['name'], 0, 1)) }}</div>
            @endif

            <div class="pf-hero__body">
                <h1 id="pf-name" class="pf-name">{{ $pp['fullName'] }}</h1>
                <p class="pf-spec">{{ implode(' · ', $pp['specialties'] ?: [$pp['primary']]) }}</p>

                <p class="pf-rating">
                    @if ($pp['ratingCount'] > 0)
                        <svg class="pf-star" viewBox="0 0 20 20" aria-hidden="true"><path d="{{ $star }}"/></svg>
                        <strong>{{ number_format($pp['ratingAvg'], 1) }}</strong>
                        <a href="#resenas">{{ $pp['ratingCount'] }} {{ $pp['ratingCount'] === 1 ? 'reseña' : 'reseñas' }}</a>
                    @else
                        <span>Aún sin reseñas</span>
                    @endif
                </p>

                <div class="pf-chips">
                    @if ($pp['hasVirtual'])<span class="pf-chip pf-chip--sky">Telemedicina</span>@endif
                    @if ($pp['hasPhysical'])<span class="pf-chip pf-chip--sky">Presencial</span>@endif
                    @if ($pp['acceptsOnline'])<span class="pf-chip">Pago en línea</span>@endif
                    @if ($pp['completed'])<span class="pf-chip pf-chip--ok">{{ $pp['completed'] }} consultas completadas</span>@endif
                </div>

                @include('partner.rethus.partials.public-badge', ['doctor' => $doctor])
                @include('partner.signature.partials.public-badges', ['doctor' => $doctor])

                @if ($pp['canBook'] && $pp['next']['label'])
                    <p class="pf-next {{ $pp['next']['available'] ? '' : 'pf-next--none' }}">
                        <span class="pf-dot" aria-hidden="true"></span>
                        @if ($pp['next']['available'])
                            <span>Próxima cita disponible: <strong>{{ $pp['next']['label'] }}</strong></span>
                        @else
                            <span>{{ $pp['next']['label'] }}</span>
                        @endif
                    </p>
                @endif

                <div class="pf-cta">
                    <a class="pf-btn" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
                    @if ($pp['canBook'])
                        <a class="pf-btn pf-btn--o" href="#contacto">Hacer una pregunta</a>
                    @endif
                </div>
            </div>
        </section>

        <div class="pf-grid">

            {{-- ================= COLUMNA PRINCIPAL ================= --}}
            <div class="pf-stack">

                {{-- Sobre el profesional --}}
                @if ($pp['bio'] !== '' || $pp['years'] > 0 || $pp['languages'] || $pp['license'] !== '')
                    <section class="pf-card" aria-labelledby="h-about">
                        <h2 id="h-about" class="pf-h2">Sobre {{ $pp['fullName'] }}</h2>

                        @if ($pp['bio'] !== '')
                            @if ($pp['bioShort'])
                                <p class="pf-bio">{{ $pp['bioShort'] }}</p>
                                <details class="pf-more">
                                    <summary>Leer biografía completa</summary>
                                    <p class="pf-bio" style="margin-top:8px">{{ $pp['bio'] }}</p>
                                </details>
                            @else
                                <p class="pf-bio">{{ $pp['bio'] }}</p>
                            @endif
                        @endif

                        <dl class="pf-facts" style="margin-top:16px">
                            @if ($pp['years'] > 0)
                                <div><dt>Experiencia</dt><dd>{{ $pp['years'] }} {{ $pp['years'] === 1 ? 'año' : 'años' }}</dd></div>
                            @endif
                            @if ($pp['languages'])
                                <div><dt>Idiomas</dt><dd>{{ implode(', ', $pp['languages']) }}</dd></div>
                            @endif
                            <div><dt>Vinculación</dt><dd>{{ $pp['linkage'] }}</dd></div>
                            @if ($pp['license'] !== '')
                                <div><dt>Registro médico</dt><dd>{{ $pp['license'] }}</dd></div>
                            @endif
                            @if ($pp['since'])
                                <div><dt>En OpenDoctor desde</dt><dd>{{ $pp['since'] }}</dd></div>
                            @endif
                        </dl>
                    </section>
                @endif

                {{-- Enfermedades y dolencias que atiende: texto visible y real (los buscadores lo leen; no se oculta ni cambia según quién mira) --}}
                @if ($pp['expertises'])
                    <section class="pf-card" aria-labelledby="h-exp">
                        <h2 id="h-exp" class="pf-h2">Enfermedades y dolencias que atiende</h2>
                        <p class="pf-note">Información declarada por el profesional.</p>
                        @foreach ($pp['expertises'] as $exp)
                            <h3 class="pf-h3" @if ($loop->first) style="margin-top:0" @endif>{{ $exp['name'] }}</h3>
                            @if ($exp['symptoms'])
                                <p class="pf-note" style="margin-bottom:6px">Síntomas con los que suelen consultar:</p>
                                <ul class="pf-tags">
                                    @foreach ($exp['symptoms'] as $symptom)
                                        <li class="pf-chip pf-chip--sky">{{ $symptom }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        @endforeach
                    </section>
                @endif

                {{-- Servicios y precios --}}
                @if ($pp['offers'])
                    <section id="servicios" class="pf-card pf-anchor" aria-labelledby="h-serv">
                        <h2 id="h-serv" class="pf-h2">Servicios y precios</h2>
                        @foreach ($pp['offers'] as $offer)
                            <div class="pf-svc">
                                <div>
                                    <p class="pf-svc__name">{{ $offer['service'] }}</p>
                                    <p class="pf-svc__meta">
                                        {{ $offer['type'] === 'virtual' ? 'Telemedicina' : 'Presencial' }}
                                        @if ($offer['duration']) · {{ $offer['duration'] }} min @endif
                                        @if ($offer['type'] === 'physical' && $offer['place']) · {{ $offer['place'] }} @endif
                                    </p>
                                </div>
                                <div class="pf-svc__act">
                                    <span class="pf-svc__price">{{ $offer['priceText'] }}</span>
                                    <a class="pf-btn pf-btn--sm" href="{{ $offer['url'] }}" aria-label="Reservar {{ $offer['service'] }}">Reservar</a>
                                </div>
                            </div>
                        @endforeach
                    </section>
                @endif

                {{-- Sedes y horarios --}}
                @if ($pp['locations'])
                    <section class="pf-card" aria-labelledby="h-loc">
                        <h2 id="h-loc" class="pf-h2">Dónde y cuándo atiende</h2>
                        @foreach ($pp['locations'] as $loc)
                            <div class="pf-loc">
                                <p class="pf-loc__t">
                                    {{ $loc['type'] === 'virtual' ? 'Telemedicina (videollamada)' : $loc['name'] }}
                                    <span class="pf-chip {{ $loc['type'] === 'virtual' ? 'pf-chip--sky' : '' }}">{{ $loc['type'] === 'virtual' ? 'Online' : 'Presencial' }}</span>
                                </p>
                                @if ($loc['type'] === 'virtual')
                                    <p>Atiende por videollamada, desde donde estés. Recibirás el acceso a la sala al reservar.</p>
                                @else
                                    @if ($loc['clinic'])<p>En {{ $loc['clinic'] }}</p>@endif
                                    @if ($loc['address'] !== '')<p>{{ $loc['address'] }}{{ $loc['city'] ? ', ' . $loc['city'] : '' }}</p>@endif
                                @endif

                                @if ($loc['schedule'])
                                    <ul class="pf-sch" aria-label="Horarios">
                                        @foreach ($loc['schedule'] as $line)
                                            <li><b>{{ $line['days'] }}</b><span>{{ $line['hours'] }}</span></li>
                                        @endforeach
                                    </ul>
                                @endif

                                @unless ($loc['canBook'])
                                    <p class="pf-note" style="margin-top:12px">{{ $pp['agendaPendingText'] }}</p>
                                @endunless
                                <div class="pf-cta" style="margin-top:12px">
                                    @if ($loc['canBook'])
                                        <a class="pf-btn pf-btn--sm" href="{{ $loc['url'] }}">Ver agenda y reservar</a>
                                    @else
                                        <a class="pf-btn pf-btn--sm" href="#contacto">Escribir al médico</a>
                                    @endif
                                    @if ($loc['mapUrl'])
                                        <a class="pf-btn pf-btn--sm pf-btn--o" href="{{ $loc['mapUrl'] }}" target="_blank" rel="noopener noreferrer">Cómo llegar</a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </section>
                @endif

                {{-- Información declarada por el profesional --}}
                @if ($pp['educations'] || $pp['insurances'] || $pp['patientTypes'] || $pp['social'])
                    <section class="pf-card" aria-labelledby="h-decl">
                        <h2 id="h-decl" class="pf-h2">Más sobre su práctica</h2>
                        <p class="pf-note">Información declarada por el profesional.</p>

                        @if ($pp['educations'])
                            <h3 class="pf-h3" style="margin-top:0">Formación</h3>
                            <ul class="pf-list">
                                @foreach ($pp['educations'] as $edu)
                                    <li>
                                        <strong>{{ $edu['title'] }}</strong>
                                        <small>{{ $edu['type'] }}@if ($edu['institution']) · {{ $edu['institution'] }}@endif @if ($edu['year']) · {{ $edu['year'] }}@endif</small>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($pp['insurances'])
                            <h3 class="pf-h3">Seguros y EPS</h3>
                            <ul class="pf-tags">
                                @foreach ($pp['insurances'] as $ins)
                                    <li class="pf-chip">{{ $ins }}</li>
                                @endforeach
                            </ul>
                            <p class="pf-note" style="margin-top:8px">Confirma la cobertura de tu plan antes de reservar.</p>
                        @endif

                        @if ($pp['patientTypes'])
                            <h3 class="pf-h3">Pacientes que atiende</h3>
                            <ul class="pf-tags">
                                @foreach ($pp['patientTypes'] as $type)
                                    <li class="pf-chip">{{ $type }}</li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($pp['social'])
                            <h3 class="pf-h3">Sitio web y redes</h3>
                            <ul class="pf-links">
                                @foreach ($pp['social'] as $link)
                                    <li><a href="{{ $link['url'] }}" target="_blank" rel="nofollow noopener noreferrer">{{ $link['label'] }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endif

                {{-- Galería (bloque original) --}}
                @if ($doctor->gallery && $doctor->gallery->isNotEmpty())
                    <section class="pf-card" aria-label="Instalaciones">
                        @include('public.profile._gallery')
                    </section>
                @endif

                {{-- Publicaciones del médico (últimas 3) --}}
                @include('public.profile._publications')

                {{-- Respuestas del médico a preguntas de pacientes (cuántas, según su plan) --}}
                @include('public.profile._answers')

                {{-- Preguntas frecuentes --}}
                @if ($pp['faqs'])
                    <section class="pf-card" aria-labelledby="h-faq">
                        <h2 id="h-faq" class="pf-h2">Preguntas frecuentes</h2>
                        @foreach ($pp['faqs'] as $faq)
                            <details class="pf-faq">
                                <summary>{{ $faq['q'] }}</summary>
                                <p>{{ $faq['a'] }}</p>
                            </details>
                        @endforeach
                    </section>
                @endif

                {{-- Reseñas (bloque original) --}}
                <div class="pf-card pf-flush">
                    <p class="pf-note" style="padding:20px 24px 0;margin:0">Solo pueden dejar reseña los pacientes que completaron una cita con este profesional en OpenDoctor. Puedes reportar una reseña inapropiada.</p>
                    @include('public.profile._reviews')
                </div>

                {{-- Contacto (bloque original) --}}
                <div id="contacto" class="pf-card pf-anchor">
                    <p class="pf-muted" style="margin:0">¿Tienes una duda antes de reservar? Escríbele al profesional.</p>
                    @include('public.profile._contact')
                </div>

                {{-- Banda para médicos (solo visitantes sin sesión, solo en el perfil institucional) --}}
                @if ($pp['isExample'])
                    @guest
                        <section class="pf-card pf-recruit" aria-labelledby="h-rec">
                            <h2 id="h-rec" class="pf-h2">¿Eres médico? Así luce un perfil en OpenDoctor</h2>
                            <p>Crea tu perfil profesional gratis: tus pacientes te encuentran, ven tus servicios y precios, y reservan en línea. Atiende por telemedicina desde el primer día.</p>

                            @if ($pp['plans'])
                                <div class="pf-scroll">
                                    <table class="pf-cmp">
                                        <caption class="sr-only" style="position:absolute;left:-9999px">Comparación de planes para médicos</caption>
                                        <thead>
                                            <tr>
                                                <th scope="col"><span style="position:absolute;left:-9999px">Característica</span></th>
                                                @foreach ($pp['plans'] as $plan)
                                                    <th scope="col">{{ $plan['name'] }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr><th scope="row">Precio</th>@foreach ($pp['plans'] as $plan)<td>{{ $plan['price'] }}</td>@endforeach</tr>
                                            <tr><th scope="row">Telemedicina</th>@foreach ($pp['plans'] as $plan)<td>{{ $plan['telemedicine'] ? 'Incluida' : '—' }}</td>@endforeach</tr>
                                            <tr><th scope="row">Consultorios físicos con mapa</th>@foreach ($pp['plans'] as $plan)<td>{{ $plan['addresses'] > 0 ? 'Hasta ' . $plan['addresses'] : 'No incluido' }}</td>@endforeach</tr>
                                            <tr><th scope="row">Servicios publicados</th>@foreach ($pp['plans'] as $plan)<td>Hasta {{ $plan['services'] }}</td>@endforeach</tr>
                                            <tr><th scope="row">Citas al año</th>@foreach ($pp['plans'] as $plan)<td>{{ $plan['appointments'] }}</td>@endforeach</tr>
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            <a class="pf-btn pf-btn--w" href="{{ url('/register-partner') }}">Crear mi perfil gratis</a>
                        </section>
                    @endguest
                @endif
            </div>

            {{-- ================= COLUMNA LATERAL ================= --}}
            <aside class="pf-aside pf-stack" aria-label="Reserva y condiciones">
                <div class="pf-card pf-aside-book">
                    @if ($pp['fromPriceText'])
                        <p class="pf-price"><small>Consulta desde</small>{{ $pp['fromPriceText'] }}</p>
                    @endif
                    {{-- latam-fase3b --}}
                    @php $foreignCountry = \App\Support\CountryDisplay::foreignFor($doctor); @endphp
                    @if ($foreignCountry)
                        <p class="pf-note" style="margin-top:8px">Atiende desde {{ $foreignCountry['name'] }}. Los precios están en {{ $foreignCountry['currency'] }}.</p>
                    @endif
                    @if ($pp['canBook'] && $pp['next']['available'])
                        <p class="pf-next" style="margin-top:12px"><span class="pf-dot" aria-hidden="true"></span><span>{{ $pp['next']['label'] }}</span></p>
                    @endif
                    <div class="pf-cta"><a class="pf-btn" style="width:100%" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a></div>
                </div>

                <div class="pf-card">
                    <h2 class="pf-h2">Reserva con tranquilidad</h2>
                    <ul class="pf-trust">
                        @if ($pp['canBook'])
                            <li><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="{{ $check }}"/></svg>Reserva en línea, sin llamadas ni filas.</li>
                            <li><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="{{ $check }}"/></svg>Confirmación por correo y recordatorios por correo y SMS.</li>
                        @endif
                        <li><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="{{ $check }}"/></svg>Reseñas solo de pacientes con una cita completada.</li>
                        @foreach ($pp['conditions'] as $condition)
                            <li><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="{{ $check }}"/></svg>{{ $condition }}</li>
                        @endforeach
                    </ul>
                </div>
            </aside>
        </div>
    </main>
</div>

{{-- Barra de reserva fija (solo móvil) --}}
<div class="pf-bookbar" role="region" aria-label="Reservar cita">
    <div class="pf-bookbar__p">
        @if ($pp['fromPriceText'])
            <span>Desde</span><strong>{{ $pp['fromPriceText'] }}</strong>
        @else
            <strong>{{ $pp['fullName'] }}</strong>
        @endif
    </div>
    <a class="pf-btn" href="{{ $ctaUrl }}">{{ $ctaLabel }}</a>
</div>

</x-guest-layout>
