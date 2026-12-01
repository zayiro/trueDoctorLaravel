{{--
    Sección pública "formatos de nota clínica" para plans/show (formatos-en-planes).
    Variables: $audience ('doctor'|'clinic'), $plans (colección de planes activos).
    Los formatos salen de config/clinical_notes.php: si se agrega uno allí, aparece aquí solo.
    Es una página pública: ante cualquier problema no muestra nada (nunca un error).
--}}
@php
    $nfFormats = [];
    $nfScribe  = [];
    try {
        $nfFormats = array_filter(
            \App\Support\ClinicalNotes\ClinicalNoteFormats::all(),
            fn ($f) => is_array($f) && ! empty($f['label'])
        );
        $nfScribe = collect($plans ?? [])
            ->where('applicable_role', $audience)
            ->where('ai_scribe_enabled', true)
            ->pluck('name')
            ->all();
    } catch (\Throwable $e) {
        $nfFormats = [];
    }
    $nfClinic = ($audience ?? 'doctor') === 'clinic';
@endphp

@if (count($nfFormats) > 0)
    <style>
        .nf-wrap{max-width:56rem;margin:2rem auto 0;padding:1.5rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:1.25rem;text-align:left}
        .nf-title{margin:0 0 .35rem;font-size:1.15rem;font-weight:800;color:#0f172a}
        .nf-lead{margin:0 0 1.1rem;font-size:.95rem;line-height:1.6;color:#475569}
        .nf-grid{display:grid;grid-template-columns:1fr;gap:.75rem;margin:0;padding:0;list-style:none}
        @media (min-width:640px){.nf-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        .nf-item{padding:.8rem 1rem;background:#fff;border:1px solid #e2e8f0;border-radius:.9rem}
        .nf-item strong{display:block;font-size:.92rem;color:#1e293b}
        .nf-item span{display:block;margin-top:.15rem;font-size:.82rem;line-height:1.45;color:#64748b}
        .nf-foot{margin:1rem 0 0;font-size:.88rem;line-height:1.6;color:#334155}
        .nf-foot b{color:#1d4ed8}
    </style>

    <div class="nf-wrap" data-nf-formatos>
        <h3 class="nf-title">Una nota clínica para cada tipo de consulta</h3>
        <p class="nf-lead">
            @if ($nfClinic)
                Tus especialistas eligen el formato de cada atención y OpenDoctor les sugiere el más adecuado según su especialidad y si es la primera vez con el paciente.
            @else
                Elige el formato de cada atención. OpenDoctor te sugiere el más adecuado según tu especialidad y si es la primera vez con el paciente; tú decides.
            @endif
            Sirve para citas virtuales y presenciales.
        </p>

        <ul class="nf-grid">
            @foreach ($nfFormats as $nfKey => $nfF)
                <li class="nf-item">
                    <strong>{{ $nfF['label'] }}</strong>
                    @if (! empty($nfF['description']))
                        <span>{{ $nfF['description'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>

        <p class="nf-foot">
            El formulario con todos los formatos está en <strong>todos los planes</strong>.
            @if (count($nfScribe) > 0)
                {{ $nfClinic ? 'El dictado con IA, que rellena por ti el formato elegido, está en' : 'El dictado con IA, que rellena por ti el formato que elijas, está en' }}
                <b>{{ implode(' y ', $nfScribe) }}</b>.
            @endif
        </p>
    </div>
@endif
