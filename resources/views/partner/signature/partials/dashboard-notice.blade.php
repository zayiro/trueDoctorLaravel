{{-- Aviso en el dashboard del DOCTOR: sale mientras no tenga la firma electrónica cargada (sin ella no puede emitir certificados).
     Variable: $doctor. Desaparece solo cuando la firma queda guardada. --}}
@php
    $fsMissing = false;
    try {
        $fsMissing = ($doctor ?? null) && !app(\App\Services\Certificates\DoctorSignature::class)->has($doctor);
    } catch (\Throwable $fsE) {
        report($fsE);
    }
@endphp
@if ($fsMissing && \Illuminate\Support\Facades\Route::has('partner.signature.show'))
<style>
    .fsd { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin: 12px 12px 20px; padding: 14px 18px; border-radius: 18px; background: #eef2ff; border: 1px solid #c7d2fe; color: #3730a3; font-size: 13px; font-weight: 700; line-height: 1.5; }
    .fsd a { color: #3730a3; text-decoration: underline; font-weight: 900; white-space: nowrap; }
</style>
<div class="fsd" role="alert">
    <span>Carga tu firma electrónica para poder emitir certificados médicos (constancias, certificados e incapacidades).</span>
    <a href="{{ route('partner.signature.show') }}">Cargar mi firma →</a>
</div>
@endif
