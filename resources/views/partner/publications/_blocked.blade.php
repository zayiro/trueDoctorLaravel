{{-- publicaciones-panel: aviso de por qué no se puede publicar ahora. Recibe $blocked: ['reason', 'action_url', 'action_label'] --}}
<div class="p-4 mb-6 text-sm text-amber-900 rounded-xl bg-amber-50 border border-amber-200">
    <p class="font-bold mb-1">Por ahora no puedes publicar</p>
    <p>{{ $blocked['reason'] }}</p>
    @if(!empty($blocked['action_url']) && !empty($blocked['action_label']))
        <a href="{{ $blocked['action_url'] }}" class="inline-block mt-3 bg-amber-600 hover:bg-amber-700 text-white font-bold px-4 py-2 rounded-lg text-xs transition">{{ $blocked['action_label'] }}</a>
    @endif
</div>
