{{--
Fase A del perfil público (médico): formación, tipos de paciente, seguros/EPS y redes.
Todo es información declarada por el profesional. Variable: $doctor.
--}}
@php
    $eduTypes = \App\Support\ProfileExtras::EDUCATION_TYPES;

    $eduRows = old('educations');
    if (! is_array($eduRows)) {
        $eduRows = $doctor->educations->map(fn ($e) => [
            'type'        => $e->type,
            'title'       => $e->title,
            'institution' => $e->institution ?? '',
            'year'        => $e->year ?? '',
        ])->values()->all();
    }
    $eduRows = array_values(array_map(fn ($r) => [
        'type'        => $r['type'] ?? 'curso',
        'title'       => $r['title'] ?? '',
        'institution' => $r['institution'] ?? '',
        'year'        => $r['year'] ?? '',
    ], array_filter($eduRows, 'is_array')));

    $ptypes     = \App\Support\ProfileExtras::PATIENT_TYPES;
    $ptSelected = old('patient_types', is_array($doctor->patient_types ?? null) ? $doctor->patient_types : []);
    if (! is_array($ptSelected)) {
        $ptSelected = [];
    }
@endphp

<!-- Aviso de visibilidad -->
<div class="pt-4 border-t border-gray-100">
    <label class="block text-sm font-medium text-gray-700 mb-1">Información pública adicional</label>
    <span class="text-xs text-gray-400 block">Lo que completes aquí se muestra en tu perfil público como «información declarada por el profesional». Tu verificación en ReTHUS se muestra aparte, con su propia insignia.</span>
</div>

<!-- Formación -->
<div class="pt-4 border-t border-gray-100"
     x-data="{
        rows: @js($eduRows),
        max: {{ \App\Support\ProfileExtras::MAX_EDUCATIONS }},
        add() { if (this.rows.length < this.max) { this.rows.push({ type: 'especializacion', title: '', institution: '', year: '' }); } },
        remove(i) { this.rows.splice(i, 1); }
     }">
    <label class="block text-sm font-medium text-gray-700 mb-1">Formación</label>
    <span class="text-xs text-gray-400 block mb-3">Tus estudios: pregrado, especialización, cursos y certificaciones. Hasta {{ \App\Support\ProfileExtras::MAX_EDUCATIONS }}.</span>

    {{-- Solo existe si Alpine cargó: evita borrar la formación guardada si falla el JavaScript --}}
    <template x-if="true"><input type="hidden" name="educations_touched" value="1"></template>

    <div x-show="rows.length === 0" class="p-4 mb-3 text-center bg-gray-50 rounded-xl text-xs text-gray-500 border border-dashed border-gray-200">
        Aún no agregas estudios. Los pacientes confían más en perfiles que muestran su formación.
    </div>

    <template x-for="(row, i) in rows" :key="i">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 p-3 mb-3 rounded-xl border border-gray-200">
            <select :name="'educations[' + i + '][type]'" x-model="row.type"
                class="w-full rounded-2xl border-slate-200 py-3 px-4 text-sm text-slate-800 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                @foreach ($eduTypes as $code => $label)
                    <option value="{{ $code }}">{{ $label }}</option>
                @endforeach
            </select>
            <input type="text" maxlength="120" :name="'educations[' + i + '][title]'" x-model="row.title"
                placeholder="Título o programa. Ej: Cardiología"
                class="w-full rounded-2xl border-slate-200 py-3 px-4 text-sm text-slate-800 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
            <input type="text" maxlength="120" :name="'educations[' + i + '][institution]'" x-model="row.institution"
                placeholder="Institución. Ej: Universidad del Valle"
                class="w-full rounded-2xl border-slate-200 py-3 px-4 text-sm text-slate-800 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
            <div class="flex items-center gap-3">
                <input type="number" min="1950" max="{{ date('Y') }}" :name="'educations[' + i + '][year]'" x-model="row.year"
                    placeholder="Año"
                    class="w-full rounded-2xl border-slate-200 py-3 px-4 text-sm text-slate-800 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                <button type="button" @click="remove(i)" class="text-xs font-bold text-gray-500 hover:text-gray-700">Quitar</button>
            </div>
        </div>
    </template>

    <div class="flex items-center gap-3">
        <button type="button" @click="add()" :disabled="rows.length >= max"
            class="inline-flex justify-center py-2 px-4 border border-gray-200 shadow-sm text-xs font-bold rounded-md text-gray-700 bg-white hover:bg-gray-50">
            + Agregar estudio
        </button>
        <span class="text-xs text-gray-400" x-text="rows.length + ' de ' + max"></span>
    </div>
</div>

<!-- Tipos de paciente -->
<div class="pt-4 border-t border-gray-100">
    <label class="block text-sm font-medium text-gray-700 mb-1">Pacientes que atiendes</label>
    <span class="text-xs text-gray-400 block mb-3">Marca los grupos de pacientes con los que trabajas habitualmente.</span>

    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
        @foreach ($ptypes as $code => $label)
            <label class="relative flex items-start p-3 rounded-xl border border-gray-200 hover:bg-gray-50 cursor-pointer transition-colors">
                <div class="flex items-center h-5">
                    <input type="checkbox" name="patient_types[]" value="{{ $code }}"
                        {{ in_array($code, $ptSelected, true) ? 'checked' : '' }}
                        class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded">
                </div>
                <div class="ml-3 text-xs font-bold text-gray-700">{{ $label }}</div>
            </label>
        @endforeach
    </div>
</div>

@include('partner.partials.profile-insurances-social', ['owner' => $doctor, 'accent' => 'blue', 'who' => 'doctor'])
