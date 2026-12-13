{{-- Popup «Enviar aviso» del directorio de usuarios: correo + notificación en la cuenta. Lo abre el botón de cada fila (evento open-user-message). --}}
@php
    $__subjectMax = \App\Services\AdminMessages\AdminMessageSettings::subjectMax();
    $__bodyMax    = \App\Services\AdminMessages\AdminMessageSettings::bodyMax();
@endphp
<div x-data="{ open: false, action: '', name: '', body: '' }"
     x-on:open-user-message.window="open = true; action = $event.detail.action; name = $event.detail.name; body = ''; $nextTick(() => $refs.subject.focus())"
     x-on:keydown.escape.window="open = false"
     x-show="open" style="display: none" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="user-message-title">
    <div class="absolute inset-0 bg-slate-900/50" x-on:click="open = false"></div>
    <form method="POST" x-bind:action="action" class="relative w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200 p-6 space-y-4">
        @csrf
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="user-message-title" class="text-lg font-bold text-slate-900">Enviar aviso</h2>
                <p class="text-sm text-slate-500 mt-0.5">Para <span class="font-semibold text-slate-700" x-text="name"></span>. Le llega por correo y como notificación en su cuenta.</p>
            </div>
            <button type="button" x-on:click="open = false" class="text-slate-400 hover:text-slate-600 text-xl leading-none" aria-label="Cerrar">&times;</button>
        </div>
        <div>
            <label for="user-message-subject" class="block text-xs font-semibold text-slate-600 mb-1">Asunto</label>
            <input x-ref="subject" id="user-message-subject" type="text" name="subject" required minlength="3" maxlength="{{ $__subjectMax }}" class="w-full border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl text-sm py-2.5" placeholder="Ej.: Actualiza tus datos de contacto">
        </div>
        <div>
            <label for="user-message-body" class="block text-xs font-semibold text-slate-600 mb-1">Mensaje</label>
            <textarea id="user-message-body" name="body" rows="6" required minlength="5" maxlength="{{ $__bodyMax }}" x-model="body" class="w-full border-slate-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-xl text-sm" placeholder="Escribe el mensaje que verá la persona."></textarea>
            <p class="text-[11px] text-slate-400 mt-1 text-right"><span x-text="body.length"></span> / {{ $__bodyMax }}</p>
        </div>
        <div class="flex items-center justify-end gap-2 pt-1">
            <button type="button" x-on:click="open = false" class="py-2 px-4 text-sm font-semibold rounded-xl bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 transition">Cancelar</button>
            <button type="submit" class="py-2 px-4 text-sm font-semibold rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 transition inline-flex items-center gap-2">
                <x-ui-icon name="bell" class="h-4 w-4" /> Enviar aviso
            </button>
        </div>
    </form>
</div>
