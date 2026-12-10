@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('administrator.dashboard')],
    ['name' => 'Gestión de Usuarios', 'href' => route('administrator.users.index')],
    ['name' => 'Quitar cortesía'],
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="py-8 px-4">

        <div class="mb-6">
            <a href="{{ route('administrator.users.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">← Volver al directorio</a>
        </div>

        <div class="border-b border-slate-200 pb-5 mb-6">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Quitar la cortesía de {{ $plan->name }}</h1>
            <p class="text-sm text-slate-500 mt-1">La cuenta vuelve al plan gratuito desde hoy. El pago de $0 queda como anulado y el movimiento queda en el historial de planes.</p>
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
                    <div class="text-xs text-slate-500">Plan regalado</div>
                    <div class="font-semibold text-slate-900">{{ $plan->name }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-xs text-slate-500">Vigente hasta</div>
                    <div class="font-semibold text-slate-900">{{ optional($subscription->ends_at)->timezone('America/Bogota')->format('d/m/Y') ?? '—' }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 sm:col-span-2">
                    <div class="text-xs text-slate-500">Motivo con el que se dio</div>
                    <div class="font-semibold text-slate-900">{{ $data['reason'] ?? '—' }}</div>
                </div>
            </div>
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1">
                <p class="font-semibold">Qué pasa al quitarla</p>
                <p>Vuelve al plan gratuito con las reglas de siempre: las sedes y los especialistas que superen lo incluido se desactivan o se pausan (nada se borra) y se le envía un correo avisándole.</p>
                <p>Si ya compró un plan de pago después de la cortesía, no se toca desde aquí: se maneja en Reembolsos de planes.</p>
            </div>
        </div>

        <form action="{{ route('administrator.users.courtesy.revoke.store', $target) }}" method="POST" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5">
            @csrf
            <div>
                <label for="reason" class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1">Motivo (queda en el historial)</label>
                <input type="text" name="reason" id="reason" value="{{ old('reason') }}" maxlength="160" required placeholder="Ej.: Fin de la promoción" class="w-full border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl text-sm py-2.5">
            </div>
            <label class="flex items-start gap-2 text-sm text-slate-700">
                <input type="checkbox" name="confirm" value="1" class="mt-1 rounded border-slate-300" {{ old('confirm') ? 'checked' : '' }}>
                <span>Confirmo que quiero quitar el {{ $plan->name }} de cortesía a esta cuenta.</span>
            </label>
            <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                <a href="{{ route('administrator.users.index') }}" class="py-2.5 px-4 text-xs font-bold uppercase tracking-wider rounded-xl bg-slate-50 text-slate-600 border border-slate-200 hover:bg-slate-100 transition">Cancelar</a>
                <button type="submit" class="py-2.5 px-5 text-xs font-black uppercase tracking-wider rounded-xl bg-red-600 text-white hover:bg-red-700 shadow-md transition">Quitar cortesía</button>
            </div>
        </form>
    </div>
</x-admin-layout>
