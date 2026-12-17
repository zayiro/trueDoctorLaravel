{{--
    Sección «Instrucciones» del admin para cualquier módulo con prompt editable (config/ai_prompts.php).
    Uso: <x-admin.prompt-editor module="ai_chat" :values="$values" :custom="$custom" :input-base="$inputBase"
            title="Instrucciones del chat" intro="…" locked="…" theme="dark|light">  (el contenido va junto al tope de caracteres)
    Dentro de un <form> que envíe los campos con su nombre; el controlador los valida con EditablePrompt::rules().
    theme: «dark» (paneles oscuros del admin, por defecto) o «light» (paneles claros).
--}}
@props(['module', 'values', 'custom' => [], 'inputBase', 'title', 'intro' => null, 'locked' => null, 'icon' => 'cpu-chip', 'theme' => 'dark'])
@php
    $def = \App\Services\AiPrompts\EditablePrompt::definition($module);
    $palette = [
        'sky' => ['border-sky-500', 'focus:ring-sky-500'],
        'indigo' => ['border-indigo-500', 'focus:ring-indigo-500'],
        'emerald' => ['border-emerald-500', 'focus:ring-emerald-500'],
    ];
    $c = $theme === 'light' ? [
        'card' => 'rounded-2xl border border-gray-100 bg-gray-50 p-5 space-y-4',
        'h2' => 'text-base font-black text-gray-800 flex items-center gap-2',
        'icon' => 'h-5 w-5 text-indigo-500',
        'intro' => 'text-gray-500 text-sm leading-relaxed',
        'lockBox' => 'rounded-xl border border-amber-100 bg-amber-50 p-3',
        'lockText' => 'text-amber-900 text-xs',
        'block' => 'bg-white rounded-xl p-4 space-y-2 border-l-4 shadow-sm',
        'label' => 'text-sm font-bold text-gray-800',
        'badgeOn' => 'text-amber-600',
        'badgeOff' => 'text-gray-400',
        'hint' => 'text-gray-500',
        'count' => "n > max ? 'text-red-600 font-bold' : 'text-gray-500'",
        'capLabel' => 'block text-sm font-bold text-gray-800',
        'capNote' => 'text-xs text-gray-500',
    ] : [
        'card' => 'bg-slate-950 border border-white/10 rounded-2xl p-6 space-y-4',
        'h2' => 'text-xl font-bold text-white flex items-center gap-2',
        'icon' => 'h-5 w-5 text-sky-400',
        'intro' => 'text-slate-400 text-sm',
        'lockBox' => 'bg-amber-500/10 border border-amber-500/30 rounded-lg p-3',
        'lockText' => 'text-slate-300 text-xs',
        'block' => 'bg-slate-900 rounded-lg p-4 space-y-2 border-l-4',
        'label' => 'text-sm font-bold text-white',
        'badgeOn' => 'text-amber-400',
        'badgeOff' => 'text-slate-500',
        'hint' => 'text-slate-400',
        'count' => "n > max ? 'text-red-400 font-bold' : 'text-slate-400'",
        'capLabel' => 'block text-sm font-semibold text-slate-300',
        'capNote' => 'text-xs text-slate-400',
    ];
    $capKey = $def['cap_key'];
    $promptCap = (int) old($capKey, $values[$capKey]);
@endphp
<div class="{{ $c['card'] }}">
    <h2 class="{{ $c['h2'] }}">
        <x-ui-icon :name="$icon" class="{{ $c['icon'] }}" />
        {{ $title }}
    </h2>
    @if ($intro)
        <p class="{{ $c['intro'] }}">{{ $intro }}</p>
    @endif

    @if ($locked)
        <div class="{{ $c['lockBox'] }}">
            <p class="{{ $c['lockText'] }}">
                <strong>🔒</strong> {{ $locked }}
            </p>
        </div>
    @endif

    @foreach ($def['texts'] as $field => $meta)
        @php($colors = $palette[$meta['color']] ?? $palette['sky'])
        <div class="{{ $c['block'] }} {{ $colors[0] }}"
             x-data="{ n: {{ mb_strlen((string) old($field, $values[$field])) }}, max: {{ $promptCap }} }">
            <div class="flex items-center justify-between gap-2">
                <label for="{{ $field }}" class="{{ $c['label'] }}">{{ $meta['label'] }}</label>
                <span class="text-xs {{ ($custom[$field] ?? false) ? $c['badgeOn'] : $c['badgeOff'] }}">{{ ($custom[$field] ?? false) ? 'Personalizado' : 'Texto original' }}</span>
            </div>
            <textarea id="{{ $field }}" name="{{ $field }}" rows="8"
                      x-on:input="n = $event.target.value.length"
                      class="{{ $inputBase }} {{ $colors[1] }} font-mono text-sm">{{ old($field, $values[$field]) }}</textarea>
            <div class="flex items-start justify-between gap-3 text-xs">
                <span class="{{ $c['hint'] }}">{{ $meta['hint'] }}</span>
                <span class="whitespace-nowrap" x-bind:class="{!! $c['count'] !!}" x-text="n + ' / ' + max"></span>
            </div>
        </div>
    @endforeach

    <div class="grid md:grid-cols-2 gap-4">
        {{ $slot }}
        <div class="space-y-1">
            <label for="{{ $capKey }}" class="{{ $c['capLabel'] }}">Largo máximo de cada texto (caracteres)</label>
            <input type="number" id="{{ $capKey }}" name="{{ $capKey }}"
                   value="{{ old($capKey, $values[$capKey]) }}"
                   class="{{ $inputBase }} focus:ring-sky-500" min="500" max="6000" required>
            <p class="{{ $c['capNote'] }}">Un texto muy largo se envía completo en cada mensaje (más costo) y hace que el modelo siga peor las reglas.</p>
        </div>
    </div>
</div>