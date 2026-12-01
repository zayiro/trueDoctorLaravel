{{-- Línea en el perfil del doctor: estado de su firma electrónica y enlace para cargarla. Variable: $doctor. --}}
@php
    $fpHas = false;
    try {
        $fpHas = ($doctor ?? null) ? app(\App\Services\Certificates\DoctorSignature::class)->has($doctor) : false;
    } catch (\Throwable $fpE) {
        report($fpE);
    }
@endphp
@if (($doctor ?? null) && \Illuminate\Support\Facades\Route::has('partner.signature.show'))
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border px-4 py-3 text-xs font-bold {{ $fpHas ? 'border-emerald-100 bg-emerald-50 text-emerald-800' : 'border-indigo-100 bg-indigo-50 text-indigo-800' }}">
        <span>{{ $fpHas ? 'Tu firma electrónica está cargada: ya puedes emitir certificados.' : 'Aún no cargas tu firma electrónica. La necesitas para emitir certificados.' }}</span>
        <a href="{{ route('partner.signature.show') }}" class="underline font-black">{{ $fpHas ? 'Ver o cambiar mi firma' : 'Cargar mi firma' }} →</a>
    </div>
@endif
