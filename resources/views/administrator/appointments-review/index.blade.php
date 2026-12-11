@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
    ['name' => 'Citas por cerrar'],
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="space-y-6">

        @if (session('success'))
            <div class="rounded-2xl border border-green-100 bg-green-50 p-4 text-sm font-medium text-green-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-2xl border border-red-100 bg-red-50 p-4 text-sm font-medium text-red-800">{{ session('error') }}</div>
        @endif

        <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
            <h1 class="flex items-center gap-2 text-xl font-black text-gray-800">
                <x-ui-icon name="exclamation-triangle" class="h-6 w-6 text-indigo-600" /> Citas por cerrar
            </h1>
            <p class="mt-1 text-sm leading-relaxed text-gray-500">
                Citas confirmadas cuya hora ya terminó y que no se cierran solas: virtuales en las que nadie entró a la sala y presenciales que nadie marcó.
                Mientras sigan así no cuentan como atendidas ni entran a las liquidaciones de los médicos.
            </p>
            <ul class="mt-3 space-y-1 text-xs text-gray-500">
                <li><span class="font-bold text-gray-700">Completar</span> y <span class="font-bold text-gray-700">No asistió</span>: la cita se paga al médico o a la clínica.</li>
                <li><span class="font-bold text-gray-700">Cancelar</span>: se libera y, si estaba pagada en línea, se abre el reembolso completo al paciente.</li>
            </ul>
        </div>

        @forelse ($items as $a)
            @php
                $virtual = $a->isVirtual();
                $paid = ($a->payment_status instanceof \BackedEnum ? $a->payment_status->value : (string) $a->payment_status) === 'paid';
            @endphp
            <div class="rounded-3xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-black text-gray-800">{{ $a->reference }}
                            <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-bold text-gray-600">{{ $virtual ? 'Virtual' : 'Presencial' }}</span>
                            <span class="ml-1 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $paid ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700' }}">{{ $paid ? 'Pagada en línea' : 'Sin pago en línea' }}</span>
                        </p>
                        <p class="mt-1 text-xs text-gray-500">
                            {{ $a->starts_at->format('d/m/Y g:i A') }} a {{ $a->ends_at->format('g:i A') }} ({{ $a->zone() }})
                            · {{ $a->doctor?->user?->name ?? 'Médico' }}@if ($a->clinic_id && $a->clinic?->user) · {{ $a->clinic->user->name }}@endif
                        </p>
                        <p class="mt-1 text-xs font-bold text-amber-700">{{ $reasons[$a->id] ?? '' }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('appointments.updateStatus', $a->id) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="completed">
                            <button type="submit" class="rounded-xl bg-indigo-600 px-3 py-2 text-xs font-bold text-white hover:bg-indigo-700">Completar</button>
                        </form>
                        <form method="POST" action="{{ route('appointments.updateStatus', $a->id) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="no_show">
                            <button type="submit" class="rounded-xl border border-gray-200 px-3 py-2 text-xs font-bold text-gray-700 hover:bg-gray-50">No asistió</button>
                        </form>
                        <form method="POST" action="{{ route('appointments.updateStatus', $a->id) }}" class="flex items-center gap-2"
                              onsubmit="return confirm('¿Cancelar esta cita? Si estaba pagada en línea se abrirá el reembolso al paciente.')">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="cancelled">
                            <input type="text" name="cancellation_notes" maxlength="500" placeholder="Motivo (opcional)" class="w-40 rounded-xl border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            <button type="submit" class="rounded-xl border border-red-200 px-3 py-2 text-xs font-bold text-red-700 hover:bg-red-50">Cancelar</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-3xl border border-gray-100 bg-white p-10 text-center shadow-sm">
                <p class="text-base font-black text-gray-800">Todo al día</p>
                <p class="mt-1 text-sm text-gray-500">No hay citas terminadas esperando que alguien las cierre.</p>
            </div>
        @endforelse
    </div>
</x-admin-layout>
