@props(['name', 'label', 'value', 'sample', 'help' => null])
{{-- agenda-sms: campo de texto de un SMS con vista previa y contador. Una sola definición para los tres textos. --}}
<div x-data="{
        text: @js(old($name, $value)),
        sample: @js($sample),
        preview() {
            let out = this.text;
            for (const [key, val] of Object.entries(this.sample)) { out = out.split('{' + key + '}').join(val); }
            return out.normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^\x20-\x7E]/g, ' ').replace(/\s+/g, ' ').trim();
        },
        parts() { const n = this.preview().length; return n <= 160 ? 1 : Math.ceil(n / 153); }
    }">
    <label for="{{ $name }}" class="block text-sm font-bold text-gray-800">{{ $label }}</label>
    @if ($help)
        <p class="mt-0.5 text-xs text-gray-500">{{ $help }}</p>
    @endif
    <textarea id="{{ $name }}" name="{{ $name }}" rows="3" maxlength="320" x-model="text"
              class="mt-1 w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
    @error($name)
        <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
    @enderror
    <div class="mt-2 rounded-xl border border-indigo-100 bg-indigo-50 p-3 text-xs leading-relaxed text-indigo-900">
        <span class="font-black uppercase tracking-wide text-indigo-700">Así lo recibe el paciente:</span>
        <span x-text="preview()"></span>
    </div>
    <p class="mt-1 text-[11px] text-gray-500">
        <span x-text="preview().length"></span> caracteres ·
        <span class="font-bold" :class="parts() > 1 ? 'text-amber-700' : 'text-emerald-700'" x-text="parts() + (parts() === 1 ? ' SMS' : ' SMS (se cobra cada parte)')"></span>
    </p>
</div>
