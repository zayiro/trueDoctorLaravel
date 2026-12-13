@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
    ['name' => 'Preguntas de pacientes', 'href' => route('partner.questions.index')],
    ['name' => 'Responder'],
];
$inputBase = 'w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200';
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="mx-auto max-w-3xl px-4 py-8">
        @if (session('success'))<div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</div>@endif
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        <p class="mb-2"><span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-bold text-blue-700">{{ $question->specialty?->name }}</span></p>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <p class="whitespace-pre-line text-sm text-slate-800">{{ $question->body }}</p>
        </div>

        @if ($question->urgency === 'Alta')
            <div class="mt-4 flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
                <x-ui-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                <p>La pregunta podría describir una urgencia. Si respondes, recomienda acudir a urgencias ({{ $emergency }}).</p>
            </div>
        @endif

        @if ($mine)
            <h3 class="mb-2 mt-8 text-lg font-bold text-slate-800">Tu respuesta</h3>
            @if ($mine->status === 'hidden')
                <div class="mb-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">El equipo de OpenDoctor ocultó esta respuesta: ya no se muestra al paciente.</div>
            @endif
            <form method="POST" action="{{ route('partner.questions.answers.update', $mine) }}" class="space-y-3">
                @csrf @method('PUT')
                <textarea name="body" rows="9" maxlength="{{ $max }}" required class="{{ $inputBase }}">{{ old('body', $mine->body) }}</textarea>
                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700"><x-ui-icon name="save" class="h-4 w-4" /> Guardar cambios</button>
                </div>
            </form>
            <form method="POST" action="{{ route('partner.questions.answers.destroy', $mine) }}" class="mt-3" onsubmit="return confirm('¿Eliminar tu respuesta? Esta acción no se puede deshacer.');">
                @csrf @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-2 text-sm font-semibold text-red-600 hover:text-red-700"><x-ui-icon name="trash" class="h-4 w-4" /> Eliminar mi respuesta</button>
            </form>
        @elseif ($block)
            <div class="mt-6 flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                <x-ui-icon name="lock-closed" class="mt-0.5 h-4 w-4 shrink-0" /> <p>{{ $block }}</p>
            </div>
        @else
            <h3 class="mb-2 mt-8 text-lg font-bold text-slate-800">Tu respuesta</h3>
            <form method="POST" action="{{ route('partner.questions.answer', $question) }}" class="space-y-3">
                @csrf
                <textarea name="body" rows="9" minlength="{{ $min }}" maxlength="{{ $max }}" required class="{{ $inputBase }}" placeholder="Responde con claridad y sin lenguaje innecesariamente técnico. Entre {{ $min }} y {{ $max }} caracteres.">{{ old('body') }}</textarea>
                <p class="text-xs text-slate-500">No incluyas correos, enlaces ni teléfonos: quien lea tu respuesta podrá reservar contigo desde tu perfil.</p>
                {{-- REVISAR CON ABOGADO --}}
                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="terms" value="1" class="mt-1 rounded border-slate-300 text-blue-600" @checked(old('terms')) required>
                    <span>Entiendo que mi respuesta es orientativa, que no reemplaza una consulta, que no se basa en un examen del paciente y que se publicará con mi nombre y mi perfil.</span>
                </label>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md transition hover:bg-blue-700"><x-ui-icon name="check" class="h-4 w-4" /> Publicar respuesta</button>
            </form>
        @endif
    </div>
</x-admin-layout>
