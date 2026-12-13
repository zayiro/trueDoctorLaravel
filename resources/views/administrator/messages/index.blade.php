@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('administrator.dashboard')],
    ['name' => 'Gestión de Usuarios', 'href' => route('administrator.users.index')],
    ['name' => 'Avisos enviados'],
];
$audienceLabel = fn ($m) => $m->audience === 'user' ? ($m->target?->name ?? 'Usuario eliminado') : (\App\Services\AdminMessages\AdminMessenger::AUDIENCES[$m->audience] ?? $m->audience);
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="px-4 py-8 space-y-6">
        <div class="border-b border-slate-200 pb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Avisos enviados</h1>
                <p class="text-sm text-slate-500 mt-1">Historial de los avisos por correo y notificación que el equipo ha enviado.</p>
            </div>
            <a href="{{ route('administrator.messages.create') }}" class="py-2 px-3 text-xs font-semibold rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition inline-flex items-center gap-2">
                <x-ui-icon name="bell" class="h-4 w-4" /> Nuevo aviso a un grupo
            </a>
        </div>

        @if (session('success'))
            <div class="p-4 text-sm text-emerald-800 rounded-xl bg-emerald-50 border border-emerald-200"><span class="font-semibold">Éxito:</span> {{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="p-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200"><span class="font-semibold">Error:</span> {{ session('error') }}</div>
        @endif

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-600 uppercase tracking-wider">
                            <th class="p-4">Fecha</th>
                            <th class="p-4">Asunto</th>
                            <th class="p-4">Para</th>
                            <th class="p-4 text-right">Enviados</th>
                            <th class="p-4 text-right">Fallidos</th>
                            <th class="p-4">Por</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm text-slate-700">
                        @forelse ($messages as $m)
                            <tr class="hover:bg-slate-50/50">
                                <td class="p-4 whitespace-nowrap text-xs text-slate-500">{{ $m->created_at->timezone('America/Bogota')->format('d/m/Y H:i') }}</td>
                                <td class="p-4"><div class="font-semibold text-slate-900">{{ $m->subject }}</div><div class="text-xs text-slate-400 mt-0.5 max-w-md truncate">{{ \Illuminate\Support\Str::limit($m->body, 90) }}</div></td>
                                <td class="p-4">{{ $audienceLabel($m) }}</td>
                                <td class="p-4 text-right font-semibold">{{ $m->sent_count }} <span class="text-slate-400 font-normal">/ {{ $m->total }}</span></td>
                                <td class="p-4 text-right {{ $m->failed_count > 0 ? 'text-red-600 font-semibold' : 'text-slate-400' }}">{{ $m->failed_count }}</td>
                                <td class="p-4 text-xs text-slate-500">{{ $m->admin?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-10 text-center text-sm text-slate-500">Todavía no se ha enviado ningún aviso.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($messages->hasPages())<div>{{ $messages->links() }}</div>@endif

        <form method="POST" action="{{ route('administrator.messages.settings') }}" class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 space-y-4 max-w-3xl">
            @csrf
            <div>
                <h2 class="text-base font-bold text-slate-900">Ajustes de envío</h2>
                <p class="text-xs text-slate-500 mt-0.5">Cuántos correos salen por minuto en un aviso a un grupo y los largos máximos. Si tu proveedor de correo tiene un límite, ponlo por debajo.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div><label class="block text-xs font-semibold text-slate-600 mb-1" for="per_minute">Correos por minuto</label>
                    <input id="per_minute" type="number" name="per_minute" min="1" max="600" value="{{ old('per_minute', $settings['per_minute']) }}" class="w-full border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl text-sm py-2.5"></div>
                <div><label class="block text-xs font-semibold text-slate-600 mb-1" for="subject_max">Largo máximo del asunto</label>
                    <input id="subject_max" type="number" name="subject_max" min="20" max="150" value="{{ old('subject_max', $settings['subject_max']) }}" class="w-full border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl text-sm py-2.5"></div>
                <div><label class="block text-xs font-semibold text-slate-600 mb-1" for="body_max">Largo máximo del mensaje</label>
                    <input id="body_max" type="number" name="body_max" min="100" max="5000" value="{{ old('body_max', $settings['body_max']) }}" class="w-full border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl text-sm py-2.5"></div>
            </div>
            @if ($errors->any())<p class="text-xs text-red-600">{{ $errors->first() }}</p>@endif
            <div class="flex justify-end"><button type="submit" class="py-2 px-4 text-sm font-semibold rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 transition">Guardar ajustes</button></div>
        </form>
    </div>
</x-admin-layout>
