{{--
Bloques compartidos (médico y clínica): seguros/EPS y redes sociales.
Variables: $owner (Doctor|Clinic), $accent ('blue'|'indigo'), $who ('doctor'|'clinic').
Solo usa clases que ya existen en los formularios actuales.
--}}
@php
    $accent = $accent ?? 'blue';
    $who    = $who ?? 'doctor';
    $cb = $accent === 'indigo'
        ? 'focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded'
        : 'focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded';

    $allInsurances = \App\Models\Insurance::where('active', true)->orderBy('name')->get();
    $insSelected   = old('insurances', $owner->insurances->pluck('id')->all());
    $insSelected   = array_map('intval', is_array($insSelected) ? $insSelected : []);

    $networks    = \App\Support\ProfileExtras::SOCIAL;
    $savedSocial = is_array($owner->social_links ?? null) ? $owner->social_links : [];
@endphp

<!-- Seguros y EPS -->
<div class="pt-4 border-t border-gray-100">
    <label class="block text-sm font-medium text-gray-700 mb-1">Seguros y EPS con los que {{ $who === 'clinic' ? 'trabaja la clínica' : 'trabajas' }}</label>
    <span class="text-xs text-gray-400 block mb-3">Marca solo los que realmente atiendes hoy. Si atiendes de forma particular, marca esa opción. Los pacientes la usan para decidir si pueden consultarte.</span>

    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
        @forelse ($allInsurances as $insurance)
            <label class="relative flex items-start p-3 rounded-xl border border-gray-200 hover:bg-gray-50 cursor-pointer transition-colors">
                <div class="flex items-center h-5">
                    <input type="checkbox" name="insurances[]" value="{{ $insurance->id }}"
                        {{ in_array((int) $insurance->id, $insSelected, true) ? 'checked' : '' }}
                        class="{{ $cb }}">
                </div>
                <div class="ml-3 text-xs font-bold text-gray-700">{{ $insurance->name }}</div>
            </label>
        @empty
            <div class="col-span-2 sm:col-span-3 p-4 text-center bg-gray-50 rounded-xl text-xs text-gray-500 border border-dashed border-gray-200">
                Aún no hay aseguradoras registradas en el sistema.
            </div>
        @endforelse
    </div>
</div>

<!-- Redes sociales y sitio web -->
<div class="pt-4 border-t border-gray-100">
    <label class="block text-sm font-medium text-gray-700 mb-1">Sitio web y redes {{ $who === 'clinic' ? 'de la clínica' : 'profesionales' }}</label>
    <span class="text-xs text-gray-400 block mb-3">Opcional. Escribe la dirección completa; solo se aceptan enlaces https de cada red. Se mostrarán como enlaces en tu perfil público.</span>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
        @foreach ($networks as $key => $net)
            <div class="flex flex-col mb-2">
                <label for="social_{{ $key }}" class="mb-1 text-slate-500 font-bold text-xs">{{ $net['label'] }}</label>
                <input type="text" id="social_{{ $key }}" name="social[{{ $key }}]" maxlength="200" inputmode="url" autocomplete="off"
                    value="{{ old('social.' . $key, $savedSocial[$key] ?? '') }}"
                    placeholder="{{ $net['placeholder'] }}"
                    class="w-full rounded-2xl border-slate-200 py-4 px-5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-inner text-slate-800">
            </div>
        @endforeach
    </div>
</div>
