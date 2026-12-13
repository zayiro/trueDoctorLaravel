<x-guest-layout
    meta_title="Haz una pregunta a nuestros médicos | OpenDoctor"
    meta_description="Escribe tu duda de salud y recibe la respuesta de un médico especialista verificado. Es anónimo: solo usamos tu correo para avisarte."
    keywords="preguntas a médicos, preguntas y respuestas de salud, consulta médica en línea, especialistas"
>
    <main class="bg-gradient-to-b from-slate-50 to-white">
        <div class="mx-auto max-w-5xl px-4 py-10 sm:py-14">

            <header class="mb-8">
                <h1 class="text-3xl font-black leading-tight text-slate-900 sm:text-4xl">Haz una pregunta a nuestros médicos</h1>
                <p class="mt-3 text-lg text-slate-600">Cuéntanos tu duda de salud y un especialista verificado te responde. Tu pregunta es anónima: tu correo solo sirve para avisarte.</p>
            </header>

            {{-- Cómo funciona --}}
            <ol class="mb-8 grid gap-3 sm:grid-cols-4">
                @foreach ([
                    ['Haces tu pregunta', 'Breve y concreta.'],
                    ['Confirmas tu correo', 'Así evitamos el spam.'],
                    ['Un médico responde', 'De la especialidad que elegiste.'],
                    ['Te avisamos', 'Por correo, con un enlace.'],
                ] as $i => [$t, $d])
                    <li class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm">
                        <span class="mb-2 flex h-6 w-6 items-center justify-center rounded-full bg-blue-600 text-xs font-bold text-white">{{ $i + 1 }}</span>
                        <p class="text-sm font-bold text-slate-900">{{ $t }}</p>
                        <p class="text-xs text-slate-500">{{ $d }}</p>
                    </li>
                @endforeach
            </ol>

            {{-- Emergencias --}}
            <div class="mb-8 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="note">
                <x-ui-icon name="exclamation-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                <p><strong>Esto no es para urgencias.</strong> Si tú o alguien cerca tiene una emergencia, llama {{ $emergency }} o acude de inmediato a urgencias. Las respuestas son informativas: no reemplazan una consulta, no confirman diagnósticos y no indican dosis de medicamentos.</p>
            </div>

            @if (session('sent'))
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 text-emerald-900" role="status">
                    <p class="flex items-center gap-2 text-lg font-bold"><x-ui-icon name="check" class="h-5 w-5" /> Revisa tu correo</p>
                    <p class="mt-2 text-sm">Te enviamos un enlace para confirmar tu pregunta. Sirve durante {{ $hours }} {{ $hours === 1 ? 'hora' : 'horas' }}; si no la confirmas, se borra sola. Si no lo ves, mira la carpeta de spam.</p>
                </div>
            @elseif (empty($specialties))
                <div class="rounded-2xl border border-slate-200 bg-white p-6 text-slate-700">
                    <p class="font-bold">Estamos incorporando médicos a esta sección.</p>
                    <p class="mt-1 text-sm">Muy pronto podrás preguntarles. Mientras tanto, puedes <a href="{{ url('/search') }}" class="font-semibold text-blue-700 underline">buscar un especialista</a>.</p>
                </div>
            @else
                <form method="POST" action="{{ route('questions.store') }}" class="space-y-6 rounded-3xl border border-slate-100 bg-white p-6 shadow-xl shadow-slate-100/60 sm:p-8" novalidate>
                    @csrf
                    <x-honeypot />

                    @if ($errors->any())
                        <div class="flex items-start gap-2 rounded-xl border border-red-100 bg-red-50 p-3 text-sm text-red-700" role="alert">
                            <x-ui-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                            <ul class="space-y-0.5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <div>
                        <label for="body" class="mb-1 block text-sm font-bold text-slate-900">Tu pregunta</label>
                        <textarea id="body" name="body" rows="5" maxlength="{{ $max }}" required
                                  class="w-full rounded-xl border-slate-200 px-4 py-3 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600"
                                  placeholder="Ej.: Desde hace una semana tengo dolor de cabeza por las tardes. ¿Qué puede ser y con qué médico debo ir?">{{ old('body') }}</textarea>
                        <p class="mt-1 flex justify-between text-xs text-slate-500">
                            <span>No escribas tu nombre, teléfono ni documento: la pregunta se publica sin tus datos.</span>
                            <span><span id="body-count">0</span> / {{ $max }}</span>
                        </p>
                    </div>

                    <div>
                        <label for="specialty_id" class="mb-1 block text-sm font-bold text-slate-900">Especialidad</label>
                        <select id="specialty_id" name="specialty_id" required class="w-full rounded-xl border-slate-200 px-4 py-3 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                            <option value="">Elige la especialidad…</option>
                            @foreach ($specialties as $s)
                                <option value="{{ $s['id'] }}" @selected((string) old('specialty_id') === (string) $s['id'])>{{ $s['name'] }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Elige el especialista al que quieres dirigir tu pregunta.</p>
                    </div>

                    <div>
                        <label for="email" class="mb-1 block text-sm font-bold text-slate-900">Tu correo</label>
                        <input id="email" name="email" type="email" autocomplete="email" required maxlength="190" value="{{ old('email') }}"
                               class="w-full rounded-xl border-slate-200 px-4 py-3 text-sm shadow-sm focus:border-blue-600 focus:ring-blue-600">
                        <p class="mt-1 text-xs text-slate-500">Solo lo usaremos para confirmar tu pregunta y avisarte la respuesta. No será visible públicamente.</p>
                    </div>

                    <div class="space-y-3 text-sm text-slate-700">
                        <label class="flex items-start gap-2">
                            <input type="checkbox" name="accept_terms" value="1" class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-600" @checked(old('accept_terms'))>
                            <span>Acepto los <a href="{{ route('questions.terms') }}" target="_blank" class="font-semibold text-blue-700 underline">términos de las preguntas</a> y la <a href="{{ route('privacy.show') }}" target="_blank" class="font-semibold text-blue-700 underline">política de privacidad</a>.</span>
                        </label>
                        <label class="flex items-start gap-2">
                            <input type="checkbox" name="accept_health" value="1" class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-600" @checked(old('accept_health'))>
                            {{-- REVISAR CON ABOGADO: consentimiento de datos sensibles (Ley 1581 de 2012) para formular una pregunta de salud. --}}
                            <span>Consiento el tratamiento de datos personales relativos a mi estado de salud para formular esta pregunta a un profesional.</span>
                        </label>
                        <label class="flex items-start gap-2">
                            <input type="checkbox" name="accept_followup" value="1" class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-600" @checked(old('accept_followup'))>
                            {{-- REVISAR CON ABOGADO: autorización expresa, separada y opcional para comunicaciones de seguimiento (Ley 1581 de 2012). --}}
                            <span><span class="text-slate-500">(Opcional)</span> Quiero que OpenDoctor me escriba más adelante para hacerme seguimiento y avisarme de médicos que me puedan ayudar. Puedo darme de baja cuando quiera.</span>
                        </label>
                    </div>

                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3.5 text-sm font-semibold text-white shadow-md transition hover:bg-blue-700 focus:ring-4 focus:ring-blue-100">
                        <x-ui-icon name="chat" class="h-4 w-4" />
                        Enviar mi pregunta
                    </button>
                </form>
                <script>
                    (function () {
                        var t = document.getElementById('body'), c = document.getElementById('body-count');
                        if (t && c) { var u = function () { c.textContent = t.value.length; }; t.addEventListener('input', u); u(); }
                    })();
                </script>
            @endif
            @include('questions._recent', ['recent' => $recent ?? collect()])
        </div>
    </main>
</x-guest-layout>
