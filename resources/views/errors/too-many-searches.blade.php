<x-guest-layout
    meta_title="Un momento, por favor | OpenDoctorOnline"
    meta_description="Hiciste varias búsquedas seguidas. Espera unos segundos y vuelve a intentarlo en OpenDoctorOnline."
    keywords="citas médicas en línea, citas médicas, telemedicina"
>
    <main class="bg-white py-16">
        <div class="max-w-xl mx-auto px-6 text-center">
            <div style="width:64px;height:64px;border-radius:999px;background:#eef2ff;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 mb-3">Un momento, por favor</h1>
            <p class="text-slate-600 text-base leading-relaxed mb-8">
                Hiciste varias búsquedas seguidas. Espera unos segundos y vuelve a intentarlo; tu búsqueda no se perdió por nada grave.
            </p>
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="javascript:history.back()" class="inline-flex items-center justify-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-black rounded-full transition">Volver e intentar de nuevo</a>
                <a href="{{ url('/') }}" class="inline-flex items-center justify-center px-6 py-3 border-2 border-blue-600 text-blue-600 font-black rounded-full hover:bg-blue-50 transition">Ir al inicio</a>
            </div>
        </div>
    </main>
</x-guest-layout>
