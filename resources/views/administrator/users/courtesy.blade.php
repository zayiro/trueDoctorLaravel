@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('administrator.dashboard')],
    ['name' => 'Gestión de Usuarios', 'href' => route('administrator.users.index')],
    ['name' => 'Subir de plan sin costo'],
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="py-8 px-4">

        <div class="mb-6">
            <a href="{{ route('administrator.users.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">← Volver al directorio</a>
        </div>

        <div class="border-b border-slate-200 pb-5 mb-6">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Subir a {{ $plan->name }} sin costo</h1>
            <p class="text-sm text-slate-500 mt-1">Cortesía de OpenDoctor: se registra como un plan comprado con descuento del 100 %. No suma a tus ingresos y queda en el historial de planes.</p>
        </div>

        @if ($errors->any())
            <div class="p-4 mb-6 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 mb-6">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Cuenta</div>
                <div class="font-semibold text-slate-900">{{ $target->name }}</div>
                <div class="text-xs text-slate-400">{{ $target->email }} · {{ $target->role === 'clinic' ? 'Centro médico' : 'Doctor' }} · ID #{{ $target->id }}</div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-xs text-slate-500">Plan actual</div>
                    <div class="font-semibold text-slate-900">{{ $currentName }}</div>
                </div>
                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                    <div class="text-xs text-emerald-700">Pasará a</div>
                    <div class="font-semibold text-emerald-900">{{ $plan->name }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-xs text-slate-500">Vigente</div>
                    <div class="font-semibold text-slate-900">Del {{ $startsAt->format('d/m/Y') }} al {{ $endsAt->format('d/m/Y') }} ({{ $plan->durationLabel() }})</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-xs text-slate-500">Valor de lista → cobrado</div>
                    <div class="font-semibold text-slate-900">${{ number_format((float) $plan->price, 0, ',', '.') }} → $0 COP</div>
                </div>
            </div>
            <p class="text-xs text-slate-500">Al terminar el periodo sigue el flujo normal: avisos de vencimiento, días de gracia y, si no renueva, vuelve al plan gratuito. Se le enviará un correo avisándole.</p>
        </div>

        <form action="{{ route('administrator.users.courtesy.store', $target) }}" method="POST" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5">
            @csrf
            <div>
                <label for="reason" class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1">Motivo (queda en el historial)</label>
                <input type="text" name="reason" id="reason" value="{{ old('reason') }}" maxlength="160" required placeholder="Ej.: Primeros 50 doctores" class="w-full border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl text-sm py-2.5">
            </div>
            <label class="flex items-start gap-2 text-sm text-slate-700">
                <input type="checkbox" name="confirm" value="1" class="mt-1 rounded border-slate-300" {{ old('confirm') ? 'checked' : '' }}>
                <span>Confirmo que quiero regalar el {{ $plan->name }} a esta cuenta desde hoy.</span>
            </label>
            <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                <a href="{{ route('administrator.users.index') }}" class="py-2.5 px-4 text-xs font-bold uppercase tracking-wider rounded-xl bg-slate-50 text-slate-600 border border-slate-200 hover:bg-slate-100 transition">Cancelar</a>
                <button type="submit" class="py-2.5 px-5 text-xs font-black uppercase tracking-wider rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 shadow-md transition">Activar {{ $plan->name }}</button>
            </div>
        </form>
    </div>
</x-admin-layout>
