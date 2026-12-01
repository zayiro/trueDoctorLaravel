{{-- Variables: $pending (solicitudes en espera, con ->blockers), $history. Solo contenido; el layout lo pone index. --}}
@php
    $drRoles = ['patient' => 'Paciente', 'doctor' => 'Médico', 'clinic' => 'Clínica'];
    $drStatus = ['cancelled' => 'Cancelada por el usuario', 'executed' => 'Cuenta eliminada', 'closed' => 'Cerrada sin eliminar'];
@endphp

@if (session('success'))<div class="mb-4 rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>@endif
@if (session('error'))<div class="mb-4 rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>@endif

<div class="bg-white shadow rounded-lg p-6">
    <h3 class="text-lg font-bold text-gray-900">En espera ({{ $pending->count() }})</h3>
    <p class="mt-1 text-sm text-gray-500">El usuario pidió eliminar su cuenta. Solo se puede ejecutar cuando se cumple el plazo y no hay datos que deban conservarse.</p>

    @forelse ($pending as $r)
        @php $due = $r->isDue(); $blocked = !empty($r->blockers); @endphp
        <div class="mt-5 rounded-lg border border-gray-200 p-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="font-semibold text-gray-900">{{ $r->name }} <span class="text-xs font-normal text-gray-500">· {{ $drRoles[$r->role] ?? $r->role }}</span></div>
                    <div class="text-sm text-gray-600">{{ $r->email }}</div>
                </div>
                <div class="text-sm text-gray-600 text-right">
                    Solicitada: {{ $r->requested_at?->locale('es')->translatedFormat('j \d\e F \d\e Y') }}<br>
                    Se puede ejecutar desde: <strong>{{ $r->scheduled_for?->locale('es')->translatedFormat('j \d\e F \d\e Y') }}</strong>
                    @if ($due)<span class="ml-1 inline-block rounded bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">Plazo cumplido</span>
                    @else<span class="ml-1 inline-block rounded bg-gray-100 px-2 py-0.5 text-xs font-bold text-gray-600">Faltan {{ max(1, (int) ceil(now()->diffInDays($r->scheduled_for, false))) }} días</span>@endif
                </div>
            </div>

            @if ($r->reason)<p class="mt-3 rounded bg-gray-50 px-3 py-2 text-sm text-gray-700">Motivo: {{ $r->reason }}</p>@endif

            <div class="mt-3 text-sm">
                @if ($blocked)
                    <span class="font-semibold text-red-700">No se puede eliminar porque tiene:</span> {{ implode(', ', $r->blockers) }}.
                @else
                    <span class="font-semibold text-green-700">Sin datos que impidan eliminarla.</span>
                @endif
            </div>

            <div class="mt-4 flex flex-wrap items-start gap-3">
                <form method="POST" action="{{ route('administrator.deletion.execute', $r->id) }}" onsubmit="return confirm('¿Eliminar definitivamente esta cuenta? No se puede deshacer.');">
                    @csrf
                    <button type="submit" @disabled(!$due || $blocked) class="rounded-md px-4 py-2 text-xs font-bold uppercase tracking-wide text-white {{ (!$due || $blocked) ? 'bg-gray-300 cursor-not-allowed' : 'bg-red-600 hover:bg-red-700' }}">Eliminar cuenta</button>
                </form>

                @if (in_array($r->role, ['doctor', 'clinic'], true))
                    <form method="POST" action="{{ route('administrator.deletion.deactivate', $r->id) }}" class="flex items-center gap-2" onsubmit="return confirm('¿Desactivar esta cuenta y cerrar la solicitud?');">
                        @csrf
                        <input type="text" name="note" maxlength="500" placeholder="Nota para el usuario (opcional)" class="rounded-md border-gray-300 text-sm">
                        <button type="submit" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-bold uppercase tracking-wide text-gray-700 hover:bg-gray-50">Desactivar y cerrar</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('administrator.deletion.close', $r->id) }}" class="flex items-center gap-2">
                    @csrf
                    <input type="text" name="note" maxlength="500" required placeholder="Por qué no se elimina" class="rounded-md border-gray-300 text-sm">
                    <button type="submit" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-bold uppercase tracking-wide text-gray-700 hover:bg-gray-50">Cerrar sin eliminar</button>
                </form>
            </div>
        </div>
    @empty
        <p class="mt-4 text-sm text-gray-500">No hay solicitudes en espera.</p>
    @endforelse
</div>

<div class="mt-8 bg-white shadow rounded-lg p-6">
    <h3 class="text-lg font-bold text-gray-900">Historial</h3>
    @forelse ($history as $h)
        <div class="mt-3 border-t border-gray-100 pt-3 text-sm text-gray-700">
            <strong>{{ $h->name }}</strong> ({{ $drRoles[$h->role] ?? $h->role }}) · {{ $h->email }}<br>
            {{ $drStatus[$h->status] ?? $h->status }} · {{ ($h->resolved_at ?? $h->cancelled_at ?? $h->updated_at)?->locale('es')->translatedFormat('j \d\e F \d\e Y') }}
            @if ($h->admin_note)<br><span class="text-gray-500">Nota: {{ $h->admin_note }}</span>@endif
        </div>
    @empty
        <p class="mt-3 text-sm text-gray-500">Aún no hay solicitudes resueltas.</p>
    @endforelse
</div>
