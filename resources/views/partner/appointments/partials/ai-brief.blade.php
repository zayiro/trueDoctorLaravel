{{-- Orientación IA para el médico tratante. Se incluye desde partner/patients/show.blade.php; $brief viene de BriefViewer::forDoctor() --}}
@php
    $state = $brief['state'] ?? 'pending';
    $d = $brief['data'] ?? [];
    $motivo = trim((string) ($brief['motivo'] ?? ''));
    $generatedAt = $brief['generated_at'] ?? null;
@endphp
<div id="orientacion-ia" class="mb-8 rounded-3xl border border-indigo-100 bg-gradient-to-br from-indigo-50/70 to-white p-6 shadow-sm">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-base font-black text-slate-800">
            <span aria-hidden="true">🧠</span> Orientación para esta consulta
        </h2>
        <span class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider text-indigo-700">Generada por IA</span>
    </div>

    @if ($motivo !== '')
        <div class="mb-4 rounded-2xl border border-slate-200 bg-white p-4">
            <div class="text-[11px] font-black uppercase tracking-wider text-slate-400">Motivo escrito por el paciente</div>
            <p class="mt-1 whitespace-pre-line text-sm font-medium text-slate-700">{{ $motivo }}</p>
        </div>
    @endif

    @if ($state === 'pending')
        <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm font-semibold text-amber-800">
            <span>⏳ Preparando la orientación… suele tardar menos de un minuto.</span>
            <button type="button" onclick="window.location.reload()" class="rounded-lg border border-amber-200 bg-white px-3 py-1 text-xs font-black uppercase tracking-wider text-amber-700 hover:bg-amber-100">Actualizar</button>
        </div>
    @elseif ($state === 'failed')
        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm font-medium text-slate-600">
            No pudimos preparar la orientación de esta cita. Puedes atender la consulta con normalidad usando el motivo escrito por el paciente.
        </div>
    @else
        @if (!empty($d['resumen']))
            <p class="text-sm font-semibold leading-relaxed text-slate-800">{{ $d['resumen'] }}</p>
        @endif

        @if (isset($d['info_suficiente']) && $d['info_suficiente'] === false)
            <p class="mt-2 rounded-xl border border-amber-100 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800">
                La información que escribió el paciente es limitada: tómalo solo como punto de partida.
            </p>
        @endif

        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
            @if (!empty($d['posibilidades']))
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <h3 class="text-xs font-black uppercase tracking-wider text-indigo-700">Posibilidades a considerar</h3>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-slate-700">
                        @foreach ($d['posibilidades'] as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @if (!empty($d['preguntas']))
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <h3 class="text-xs font-black uppercase tracking-wider text-indigo-700">Preguntas para indagar</h3>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-slate-700">
                        @foreach ($d['preguntas'] as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @if (!empty($d['senales_alarma']))
                <div class="rounded-2xl border border-red-100 bg-red-50/70 p-4">
                    <h3 class="text-xs font-black uppercase tracking-wider text-red-700">Señales de alarma a descartar</h3>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-red-900">
                        @foreach ($d['senales_alarma'] as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @if (!empty($d['sugerencias']))
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <h3 class="text-xs font-black uppercase tracking-wider text-indigo-700">Ideas para la consulta</h3>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-slate-700">
                        @foreach ($d['sugerencias'] as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <p class="mt-4 text-[11px] leading-relaxed text-slate-400">
        Orientación generada automáticamente por inteligencia artificial a partir de lo que el paciente escribió al reservar
        (más su edad y sexo). No es un diagnóstico ni reemplaza tu criterio clínico: confírmala en la consulta.
        Solo tú la ves.@if ($generatedAt) Generada el {{ $generatedAt->format('d/m/Y H:i') }}.@endif
    </p>
</div>
