{{--
Campos de «Enfermedades que atiendo» (los usan index y edit: una sola fuente).
Variables: $action, $method ('POST'|'PUT'), $submit (texto del botón), $expertise (opcional), $cancelUrl (opcional).
--}}
@php
    $initialSymptoms = old('symptoms_keywords', $expertise->symptoms_keywords ?? '');
    $maxSymptoms     = \App\Support\ExpertiseText::MAX_SYMPTOMS;
    $maxLength       = \App\Support\ExpertiseText::MAX_SYMPTOM_LENGTH;
@endphp

<form action="{{ $action }}" method="POST" id="expertise-form" novalidate>
    @csrf
    @if (($method ?? 'POST') !== 'POST')
        @method($method)
    @endif

    @if ($errors->any())
        <div class="mb-5 flex items-start gap-2 rounded-xl border border-red-100 bg-red-50 p-3 text-sm text-red-700" role="alert">
            <x-ui-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
            <ul class="space-y-0.5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Paso 1 --}}
    <div class="mb-6">
        <label for="disease_name" class="mb-1 block text-sm font-bold text-gray-900 dark:text-gray-100">
            <span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded-full bg-blue-600 text-[11px] text-white">1</span>
            ¿Qué enfermedad o dolencia atiendes?
        </label>
        <input type="text" name="disease_name" id="disease_name" maxlength="255" required
               value="{{ old('disease_name', $expertise->disease_name ?? '') }}"
               class="w-full rounded-xl border-gray-200 px-4 py-3 text-sm shadow-sm transition duration-150 focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
               placeholder="Ej: Migraña, Gastritis, Hipertensión">
        <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">Una enfermedad por registro. Usa el nombre que reconocería un paciente.</p>
    </div>

    {{-- Paso 2 --}}
    <div class="mb-6">
        <label for="tag-input" class="mb-1 block text-sm font-bold text-gray-900 dark:text-gray-100">
            <span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded-full bg-blue-600 text-[11px] text-white">2</span>
            ¿Con qué síntomas llegan tus pacientes?
        </label>
        <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">
            Escríbelos como los escribiría un paciente en Google y presiona <strong>Enter</strong> después de cada uno. Ej.: <em>dolor de cabeza</em>, <em>mareos</em>, <em>sensibilidad a la luz</em>.
        </p>
        <input type="text" id="tag-input" maxlength="{{ $maxLength }}" autocomplete="off"
               class="mb-2 w-full rounded-xl border-gray-200 px-4 py-3 text-sm shadow-sm transition duration-150 focus:border-blue-600 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
               placeholder="Escribe un síntoma y presiona Enter">
        <div id="tags-container" class="flex min-h-[64px] flex-wrap content-start gap-2 rounded-xl border border-gray-100 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900/50" aria-live="polite"></div>
        <p class="mt-1.5 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
            <span id="tags-hint">Agrega al menos uno.</span>
            <span><span id="tags-count">0</span> de {{ $maxSymptoms }}</span>
        </p>
        <input type="hidden" name="symptoms_keywords" id="hidden-symptoms-input" value="{{ $initialSymptoms }}">
    </div>

    <div class="flex flex-col items-center justify-end gap-3 border-t border-gray-100 pt-5 dark:border-gray-700 sm:flex-row">
        @if (!empty($cancelUrl))
            <a href="{{ $cancelUrl }}"
               class="w-full rounded-xl border border-gray-200 bg-white px-5 py-3 text-center text-sm font-semibold text-gray-700 shadow-sm transition duration-150 hover:bg-gray-50 sm:w-auto dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">
                Cancelar
            </a>
        @endif
        <button type="submit"
                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-md transition duration-200 hover:bg-blue-700 focus:ring-4 focus:ring-blue-100 sm:w-auto">
            <x-ui-icon name="save" class="h-4 w-4" />
            {{ $submit }}
        </button>
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var MAX = {{ $maxSymptoms }};
        var form = document.getElementById('expertise-form');
        var input = document.getElementById('tag-input');
        var box = document.getElementById('tags-container');
        var hidden = document.getElementById('hidden-symptoms-input');
        var count = document.getElementById('tags-count');
        var hint = document.getElementById('tags-hint');
        if (!form || !input || !box || !hidden) { return; }

        var tags = [];
        var seen = function (text) { return tags.some(function (t) { return t.toLowerCase() === text.toLowerCase(); }); };

        function add(raw) {
            var parts = String(raw).split(/[,;]+/);
            parts.forEach(function (p) {
                var text = p.replace(/\s+/g, ' ').trim();
                if (text !== '' && tags.length < MAX && !seen(text)) { tags.push(text); }
            });
            render();
        }

        function render() {
            box.textContent = '';
            tags.forEach(function (tag, i) {
                var chip = document.createElement('span');
                chip.className = 'inline-flex select-none items-center gap-1.5 rounded-full border border-blue-100 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-800';
                var label = document.createElement('span');
                label.textContent = tag;
                var close = document.createElement('button');
                close.type = 'button';
                close.setAttribute('aria-label', 'Quitar ' + tag);
                close.className = 'text-blue-400 transition-colors hover:text-blue-700 focus:outline-none';
                close.textContent = '✕';
                close.addEventListener('click', function () { tags.splice(i, 1); render(); input.focus(); });
                chip.appendChild(label);
                chip.appendChild(close);
                box.appendChild(chip);
            });
            hidden.value = tags.join(', ');
            count.textContent = tags.length;
            hint.textContent = tags.length === 0 ? 'Agrega al menos uno.' : (tags.length >= MAX ? 'Llegaste al máximo.' : 'Puedes agregar más.');
            input.disabled = tags.length >= MAX;
        }

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ',') {
                e.preventDefault();
                add(input.value);
                input.value = '';
            }
        });
        input.addEventListener('paste', function (e) {
            var text = (e.clipboardData || window.clipboardData).getData('text');
            if (/[,;\n]/.test(text)) { e.preventDefault(); add(text.replace(/\n/g, ',')); }
        });
        input.addEventListener('blur', function () { if (input.value.trim() !== '') { add(input.value); input.value = ''; } });

        // Lo que quedó escrito sin presionar Enter también cuenta al guardar
        form.addEventListener('submit', function (e) {
            if (input.value.trim() !== '') { add(input.value); input.value = ''; }
            if (tags.length === 0) {
                e.preventDefault();
                hint.textContent = 'Agrega al menos un síntoma antes de guardar.';
                hint.classList.add('text-red-600');
                input.focus();
            }
        });

        add(hidden.value.replace(/\n/g, ','));
    });
</script>
