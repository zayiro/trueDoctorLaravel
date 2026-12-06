{{-- publicaciones-web: respuesta amable cuando una publicación o un autor no está disponible (nunca un error crudo) --}}
<x-guest-layout :meta_title="$title . ' | ' . config('app.name')" meta_robots="noindex,follow">
    <div class="max-w-xl mx-auto px-4 py-20 text-center">
        <p class="text-5xl mb-4" aria-hidden="true">📄</p>
        <h1 class="text-2xl font-black text-slate-800 mb-2">{{ $title }}</h1>
        <p class="text-slate-600 mb-8">{{ $message }}</p>
        <div class="flex flex-wrap justify-center gap-3">
            <a href="{{ route('publications.index') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-2.5 rounded-xl text-sm transition">Ver publicaciones</a>
            <a href="{{ url('/') }}" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold px-6 py-2.5 rounded-xl text-sm transition">Ir al inicio</a>
        </div>
    </div>
</x-guest-layout>
