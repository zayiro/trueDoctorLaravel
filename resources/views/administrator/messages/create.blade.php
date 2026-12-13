@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('administrator.dashboard')],
    ['name' => 'Gestión de Usuarios', 'href' => route('administrator.users.index')],
    ['name' => 'Aviso a un grupo'],
];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="px-4 py-8 space-y-6 max-w-3xl">
        <div class="border-b border-slate-200 pb-5">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Aviso a un grupo de usuarios</h1>
            <p class="text-sm text-slate-500 mt-1">Cada persona recibe un correo y una notificación en su cuenta. Es para avisos del equipo (cambios, mantenimiento, novedades de su cuenta), no para publicidad.</p>
        </div>

        @if (session('error'))
            <div class="p-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200"><span class="font-semibold">Error:</span> {{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="p-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200">
                <ul class="list-disc pl-5 space-y-0.5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('administrator.messages.store') }}"
              x-data="{ counts: @js($counts), audience: @js(old('audience', 'patient')), body: @js(old('body', '')), confirmed: false }"
              class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 space-y-5">
            @csrf
            <div>
                <label for="audience" class="block text-xs font-semibold text-slate-600 mb-1">¿A quién?</label>
                <select id="audience" name="audience" x-model="audience" x-on:change="confirmed = false" class="w-full border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl text-sm py-2.5">
                    @foreach (\App\Services\AdminMessages\AdminMessenger::AUDIENCES as $key => $label)
                        <option value="{{ $key }}">{{ $label }} ({{ $counts[$key] }})</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-400 mt-1">Solo cuentas con correo verificado. Los administradores no reciben avisos masivos.</p>
            </div>
            <div>
                <label for="subject" class="block text-xs font-semibold text-slate-600 mb-1">Asunto</label>
                <input id="subject" type="text" name="subject" value="{{ old('subject') }}" required minlength="3" maxlength="{{ $subjectMax }}" class="w-full border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl text-sm py-2.5">
            </div>
            <div>
                <label for="body" class="block text-xs font-semibold text-slate-600 mb-1">Mensaje</label>
                <textarea id="body" name="body" rows="8" required minlength="5" maxlength="{{ $bodyMax }}" x-model="body" class="w-full border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl text-sm"></textarea>
                <p class="text-[11px] text-slate-400 mt-1 text-right"><span x-text="body.length"></span> / {{ $bodyMax }}</p>
            </div>

            <input type="hidden" name="confirm_total" x-bind:value="counts[audience]">
            <label class="flex items-start gap-3 p-4 rounded-xl bg-amber-50 border border-amber-200 text-sm text-amber-900">
                <input type="checkbox" name="confirm" value="1" x-model="confirmed" class="mt-0.5 rounded border-amber-300 text-indigo-600 focus:ring-indigo-500">
                <span>Confirmo que quiero enviar este aviso a <strong x-text="counts[audience]"></strong> personas. Una vez enviado no se puede retirar. Se envía poco a poco (unos {{ $perMinute }} por minuto).</span>
            </label>

            <div class="flex items-center justify-end gap-2">
                <a href="{{ route('administrator.users.index') }}" class="py-2 px-4 text-sm font-semibold rounded-xl bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 transition">Cancelar</a>
                <button type="submit" x-bind:disabled="!confirmed || counts[audience] === 0" class="py-2 px-4 text-sm font-semibold rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 transition inline-flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                    <x-ui-icon name="bell" class="h-4 w-4" /> Enviar aviso
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>
