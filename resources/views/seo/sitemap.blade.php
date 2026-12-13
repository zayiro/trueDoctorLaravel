<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    {{-- Página principal --}}
    <url>
        <loc>https://opendoctor.online/</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>

    {{-- Páginas estáticas públicas --}}
    <url>
        <loc>https://opendoctor.online/search</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>

    {{-- Landing de campañas "Doctores cerca de mí" (la variante ?ciudad= NO va aquí: su canonical es esta URL) --}}
    <url>
        <loc>https://opendoctor.online/doctores-cerca-de-mi</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>

    {{-- Chat de Salud con IA (página pública de ventas) --}}
    <url>
        <loc>https://opendoctor.online/chat-salud-ia</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>

    <url>
        <loc>https://opendoctor.online/search-symptom</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>

    <url>
        <loc>https://opendoctor.online/medical-analysis</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>

    <url>
        <loc>https://opendoctor.online/skin-analysis</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>

    <url>
        <loc>https://opendoctor.online/contact</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>

    <url>
        <loc>https://opendoctor.online/about</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.5</priority>
    </url>

    <url>
        <loc>https://opendoctor.online/terms</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>

    <url>
        <loc>https://opendoctor.online/privacy</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>yearly</changefreq>
        <priority>0.3</priority>
    </url>

    <url>
        <loc>https://opendoctor.online/plans/show</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>

    {{-- Recorrido guiado público para médicos y clínicas --}}
    <url>
        <loc>https://opendoctor.online/tour</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>

    {{-- Mapa del sitio (página para personas) --}}
    <url>
        <loc>https://opendoctor.online/mapa-del-sitio</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.4</priority>
    </url>

    {{-- Página pública de elección de registro (Doctor, Clínica o Paciente) --}}
    <url>
        <loc>https://opendoctor.online/register-options</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>

    {{-- Ecosistema OpenDoctor (PDF público del footer). Solo aparece si el archivo existe. --}}
    @php($odEcoPdfPath = public_path('images/OpenDoctorOnline_Ecosistema-de-Salud-Digital-y-Médico-IA.pdf'))
    @if (is_file($odEcoPdfPath))
    <url>
        <loc>https://opendoctor.online/images/OpenDoctorOnline_Ecosistema-de-Salud-Digital-y-M%C3%A9dico-IA.pdf</loc>
        <lastmod>{{ \Carbon\Carbon::createFromTimestamp(filemtime($odEcoPdfPath))->toIso8601String() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>
    @endif

    {{-- Directorio de síntomas indexados --}}
    <url>
        <loc>https://opendoctor.online/sintomas</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>

    @foreach($indexedSymptoms as $symptom)
    <url>
        <loc>https://opendoctor.online/sintomas/{{ $symptom->slug }}</loc>
        <lastmod>{{ $symptom->updated_at->toIso8601String() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.7</priority>
    </url>
    @endforeach

    {{-- Perfiles públicos de médicos --}}
    @foreach($doctors as $doctor)
    <url>
        <loc>{{ route('partner.profile.show', ['slug' => $doctor->slug]) }}</loc>
        <lastmod>{{ $doctor->updated_at->toIso8601String() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    @endforeach

    {{-- Perfiles públicos de clínicas --}}
    @foreach($clinics as $clinic)
    <url>
        <loc>{{ route('partner.profile.show', ['slug' => $clinic->slug]) }}</loc>
        <lastmod>{{ $clinic->updated_at->toIso8601String() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    @endforeach

    {{-- Publicaciones de médicos --}}
    @php($publicationPages = $publicationPages ?? ['publications' => [], 'authors' => []])
    <url>
        <loc>https://opendoctor.online/publications</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>0.7</priority>
    </url>
    @foreach($publicationPages['publications'] as $publication)
    <url>
        <loc>https://opendoctor.online/publications/{{ $publication->slug }}</loc>
        <lastmod>{{ ($publication->content_updated_at ?? $publication->published_at ?? $publication->updated_at)->toIso8601String() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>
    @endforeach
    @foreach($publicationPages['authors'] as $author)
    <url>
        <loc>https://opendoctor.online/publications/author/{{ $author->slug }}</loc>
        <lastmod>{{ $author->updated_at->toIso8601String() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.5</priority>
    </url>
    @endforeach

    {{-- Preguntas respondidas por médicos (solo las que tienen respuesta publicada) --}}
    @php($questionPages = $questionPages ?? collect())
    @if ($questionPages->isNotEmpty())
    <url>
        <loc>{{ route('questions.answered') }}</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>0.7</priority>
    </url>
    @foreach($questionPages as $qp)
    <url>
        <loc>{{ route('questions.show', $qp->slug) }}</loc>
        <lastmod>{{ \Carbon\Carbon::parse($qp->last_answer_at ?? $qp->updated_at)->toIso8601String() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.6</priority>
    </url>
    @endforeach
    @endif

    {{-- Especialidades médicas --}}
    @foreach(\App\Support\SearchIndexing::filter($specialties) as $specialty)
    <url>
        <loc>https://opendoctor.online/search?specialty={{ $specialty->slug }}</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>0.7</priority>
    </url>
    @endforeach
</urlset>
