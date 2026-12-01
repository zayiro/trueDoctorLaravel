<div class="space-y-6">
    {{-- Badge IA (activado por fillForm en show.blade.php) --}}
    <div id="ai-assisted-badge" style="display:none"
         class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        Campos prellenados por IA — revisa antes de guardar
    </div>

    {{-- Campos ocultos de contexto --}}
    <input type="hidden" name="appointment_id" value="{{ $appointmentId ?? '' }}">

    {{-- METADATOS (no encriptados) --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        {{-- Tipo de registro --}}
        <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">
                Tipo de registro <span class="text-red-600">*</span>
            </label>
            <select name="entry_type" required
                    class="block w-full border-slate-200 rounded-xl shadow-sm text-sm focus:ring-blue-500 focus:border-blue-500">
                <option value="consultation" {{ old('entry_type', 'consultation') == 'consultation' ? 'selected' : '' }}>Consulta</option>
                <option value="follow_up" {{ old('entry_type') == 'follow_up' ? 'selected' : '' }}>Seguimiento</option>
                <option value="emergency" {{ old('entry_type') == 'emergency' ? 'selected' : '' }}>Urgencia</option>
                <option value="note" {{ old('entry_type') == 'note' ? 'selected' : '' }}>Nota</option>
            </select>
            @error('entry_type')
                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Código CIE-10 --}}
        <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">
                Código CIE-10
            </label>
            <input type="text" name="cie10_code" id="cie10_code"
                   value="{{ old('cie10_code') }}"
                   placeholder="Ej: J30.1"
                   class="block w-full border-slate-200 rounded-xl shadow-sm text-sm focus:ring-blue-500 focus:border-blue-500">
            <span class="text-gray-400 text-xs">Opcional — puede dejarlo vacío si no está seguro</span>
            @error('cie10_code')
                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Checkbox IA Asistida --}}
        <div class="flex flex-col items-end">
            <label class="inline-flex items-center gap-2 cursor-pointer select-none pb-2">
                <input type="hidden" name="ai_assisted" value="0">
                <input type="checkbox" name="ai_assisted" id="ai_assisted_checkbox" value="1"
                       {{ old('ai_assisted') ? 'checked' : '' }}
                       class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <div>
                    <span class="text-sm text-slate-600">Asistido por IA</span>
                    <p class="text-xs text-slate-400">
                        Marcado automáticamente cuando la IA redactó la nota.
                    </p>
                </div>
            </label>
        </div>
    </div>

    @include('partner.notes.fields', ['history' => null, 'appointmentId' => $appointmentId ?? null])

    {{-- MEDICAMENTO NUEVO (opcional) --}}
    <div x-data="{ addMedication: {{ old('medication_name') ? 'true' : 'false' }} }"
         class="border border-dashed border-slate-200 rounded-2xl p-5 bg-slate-50/50">
        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
            <input type="checkbox" x-model="addMedication" id="medication_toggle"
                   class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
            <span class="text-sm font-medium text-slate-700">Agregar medicamento a la ficha del paciente</span>
        </label>

        <div x-show="addMedication" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Nombre del medicamento</label>
                <input type="text" name="medication_name" id="medication_name"
                       value="{{ old('medication_name') }}"
                       class="block w-full border-slate-200 rounded-xl shadow-sm text-sm focus:ring-blue-500 focus:border-blue-500">
                @error('medication_name')
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Dosis</label>
                <input type="text" name="medication_dosage" id="medication_dosage"
                       placeholder="Ej: 500mg" value="{{ old('medication_dosage') }}"
                       class="block w-full border-slate-200 rounded-xl shadow-sm text-sm focus:ring-blue-500 focus:border-blue-500">
                @error('medication_dosage')
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Frecuencia</label>
                <input type="text" name="medication_frequency" id="medication_frequency"
                       placeholder="Ej: Cada 12 horas" value="{{ old('medication_frequency') }}"
                       class="block w-full border-slate-200 rounded-xl shadow-sm text-sm focus:ring-blue-500 focus:border-blue-500">
                @error('medication_frequency')
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Notas</label>
                <input type="text" name="medication_notes" id="medication_notes"
                       placeholder="Ej: Tomar después del desayuno" value="{{ old('medication_notes') }}"
                       class="block w-full border-slate-200 rounded-xl shadow-sm text-sm focus:ring-blue-500 focus:border-blue-500">
                @error('medication_notes')
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>
</div>