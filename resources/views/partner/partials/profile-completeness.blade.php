{{--
Medidor de completitud del perfil público (panel del profesional / clínica).
Variable: $c = ['percent' => int, 'missing' => [['label','tip','weight'], ...], 'upsell' => ?string]
Usa estilos en línea para la barra: se ve igual sin recompilar Tailwind.
--}}
@php
    $pct      = (int) ($c['percent'] ?? 0);
    $missing  = array_slice($c['missing'] ?? [], 0, 3);
    $upsell   = $c['upsell'] ?? null;
    $barColor = $pct >= 80 ? '#059669' : ($pct >= 50 ? '#2563eb' : '#d97706');
@endphp
<div class="mb-6 p-4 rounded-2xl border border-gray-100 bg-white shadow-sm" role="status">
    <div class="flex items-center justify-between mb-2">
        <p class="text-sm font-bold text-gray-800">Tu perfil público está al {{ $pct }}%</p>
        <span class="text-xs text-gray-500">Un perfil completo recibe más citas</span>
    </div>

    <div style="height:8px;border-radius:9999px;background:#e5e7eb;overflow:hidden" aria-hidden="true">
        <div style="height:8px;width:{{ $pct }}%;background:{{ $barColor }};border-radius:9999px"></div>
    </div>

    @if (count($missing))
        <ul class="mt-3 space-y-1">
            @foreach ($missing as $item)
                <li class="text-xs text-gray-600">• <strong>{{ $item['label'] }}:</strong> {{ $item['tip'] }}</li>
            @endforeach
        </ul>
    @else
        <p class="mt-3 text-xs text-emerald-700 font-semibold">¡Tu perfil está completo!</p>
    @endif

    @if ($upsell)
        <p class="mt-3 pt-3 border-t border-gray-100 text-xs text-gray-600">{{ $upsell }}</p>
    @endif
</div>
