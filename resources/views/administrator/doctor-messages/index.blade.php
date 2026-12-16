@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('administrator.dashboard')],
    ['name' => 'Mensajes a médicos'],
];
$tab = fn (string $s) => $status === $s ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50';
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="px-4 py-8 space-y-6">
        <div class="border-b border-slate-200 pb-5">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Mensajes a médicos</h1>
            <p class="text-sm text-slate-500 mt-1">Lo que los visitantes escriben desde el perfil de un médico llega aquí primero. Al aprobar, el mensaje se reenvía al correo del médico; al descartar, se elimina.</p>
        </div>

        @if (session('success'))
            <div class="p-4 text-sm text-emerald-800 rounded-xl bg-emerald-50 border border-emerald-200"><span class="font-semibold">Listo:</span> {{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="p-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200"><span class="font-semibold">Atención:</span> {{ session('error') }}</div>
        @endif

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('administrator.doctor-messages.index') }}" class="py-2 px-3 text-xs font-semibold rounded-lg border transition {{ $tab('pending') }}">Pendientes ({{ $pendingCount }})</a>
            <a href="{{ route('administrator.doctor-messages.index', ['status' => 'approved']) }}" class="py-2 px-3 text-xs font-semibold rounded-lg border transition {{ $tab('approved') }}">Enviados al médico ({{ $approvedCount }})</a>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
            <div class="divide-y divide-slate-100">
                @forelse ($items as $m)
                    @php
                        $doc = $m->doctor;
                        $docName = $doc?->user?->name ?? 'Médico eliminado';
                        $docTitle = $doc?->gender === 'female' ? 'Dra. ' : 'Dr. ';
                    @endphp
                    <div class="py-4 flex flex-col gap-3 sm:flex-row sm:justify-between sm:gap-6">
                        <div class="min-w-0 flex-1 break-words">
                            <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Para</div>
                            <div class="font-semibold text-slate-900">
                                {{ $doc ? $docTitle . $docName : $docName }}
                                @if ($doc && filled($doc->slug))
                                    <a href="{{ route('partner.profile.show', ['slug' => $doc->slug]) }}" target="_blank" rel="noopener" class="ml-2 text-xs font-semibold text-blue-700 underline">Ver perfil →</a>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500">{{ $doc?->user?->email ?: 'Sin correo registrado' }}</div>

                            <div class="mt-3 text-xs font-semibold uppercase tracking-wide text-slate-400">De</div>
                            <div class="font-semibold text-slate-900">{{ $m->client_name }}</div>
                            <div class="text-xs text-slate-500">{{ $m->client_email }} · {{ $m->client_phone ?: 'Sin teléfono' }}</div>

                            <p class="text-slate-700 mt-3 whitespace-pre-line">{{ $m->message }}</p>
                            <div class="text-xs text-slate-400 mt-2">
                                {{ $m->created_at->timezone('America/Bogota')->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY [a las] H:mm') }}
                                @if ($m->status === 'approved')
                                    <span class="ml-2 inline-block rounded-full bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700">✓ Enviado {{ $m->mailed_at?->timezone('America/Bogota')->format('d/m/Y H:i') ?? '' }}@if ($m->approver) por {{ $m->approver->name }}@endif</span>
                                @endif
                            </div>
                        </div>

                        @if ($m->status === 'pending')
                            <div class="flex items-start gap-2 shrink-0">
                                <form method="POST" action="{{ route('administrator.doctor-messages.approve', $m->id) }}" onsubmit="this.querySelector('button').disabled = true;">
                                    @csrf
                                    <button type="submit" class="py-2 px-4 text-sm font-semibold rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 transition disabled:opacity-60">Aprobar y enviar</button>
                                </form>
                                <form method="POST" action="{{ route('administrator.doctor-messages.discard', $m->id) }}" onsubmit="return confirm('¿Descartar este mensaje? Se eliminará y no se puede recuperar.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="py-2 px-4 text-sm font-semibold rounded-xl bg-red-50 text-red-700 hover:bg-red-100 transition">Descartar</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="p-10 text-center">
                        <p class="text-base font-medium text-slate-900">{{ $status === 'pending' ? 'No hay mensajes pendientes' : 'Todavía no se ha enviado ninguno' }}</p>
                        <p class="text-sm text-slate-500 mt-1">{{ $status === 'pending' ? 'Cuando alguien escriba desde el perfil de un médico, aparecerá aquí.' : 'Los mensajes aprobados quedan listados aquí.' }}</p>
                    </div>
                @endforelse
            </div>
        </div>

        @if ($items->hasPages())<div>{{ $items->links() }}</div>@endif
    </div>
</x-admin-layout>
