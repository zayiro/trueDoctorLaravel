{{-- Aviso en el dashboard de la CLÍNICA: cuántos de sus doctores activos aún no tienen firma electrónica cargada.
     No sale si todos la tienen o si la clínica no tiene doctores. Variable: $clinic (Clinic o null). --}}
@php
    $fcTotal = 0;
    $fcPending = 0;
    try {
        if (($clinic ?? null) instanceof \App\Models\Clinic) {
            $fcSvc = app(\App\Services\Certificates\DoctorSignature::class);
            $fcDocs = $clinic->doctors->filter(fn ($d) => (bool) $d->active);
            $fcTotal = $fcDocs->count();
            $fcPending = $fcDocs->filter(fn ($d) => !$fcSvc->has($d))->count();
        }
    } catch (\Throwable $fcE) {
        report($fcE);
    }
    $fcUrl = \Illuminate\Support\Facades\Route::has('partner.clinic.doctors.index') ? route('partner.clinic.doctors.index') : null;
@endphp
@if ($fcPending > 0)
<style>
    .fsc { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin: 12px 12px 20px; padding: 14px 18px; border-radius: 18px; background: #eef2ff; border: 1px solid #c7d2fe; color: #3730a3; font-size: 13px; font-weight: 700; line-height: 1.5; }
    .fsc a { color: #3730a3; text-decoration: underline; font-weight: 900; white-space: nowrap; }
</style>
<div class="fsc" role="alert">
    <span>
        <strong>Sin firma electrónica cargada, un doctor no puede emitir certificados.</strong><br>
        {{ $fcPending }} de {{ $fcTotal }} {{ $fcTotal === 1 ? 'doctor activo de tu clínica aún no la tiene' : 'doctores activos de tu clínica aún no la tienen' }}. Cada doctor la carga desde su propio perfil.
    </span>
    @if ($fcUrl)
        <a href="{{ $fcUrl }}">Ver mis doctores →</a>
    @endif
</div>
@endif
