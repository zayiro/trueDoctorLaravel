{{-- Insignias PÚBLICAS de certificados en la ficha del doctor. Variable: $doctor (Doctor o null).
     Salen SOLO si el doctor puede emitir de verdad (misma regla que el emisor): tarjeta profesional + firma electrónica cargada.
     «Incapacidades médicas» exige además ReTHUS vigente y habilitación (NIT y REPS) completa.
     REVISAR CON ABOGADO: los textos. No promete que una entidad lo acepte. --}}
@php
    $pcCert = false;
    $pcIncap = false;
    try {
        if (($doctor ?? null) instanceof \App\Models\Doctor
            && filled($doctor->medical_license)
            && app(\App\Services\Certificates\DoctorSignature::class)->has($doctor)) {
            $pcCert = true;
            $pcIncap = $doctor->hasValidRethus()
                && (bool) (app(\App\Services\Incapacity\Habilitation::class)->forDoctor($doctor)['ok'] ?? false);
        }
    } catch (\Throwable $pcE) {
        report($pcE);
    }
@endphp
@if ($pcCert)
    <div class="pf-chips" style="margin-top: 8px;">
        <span class="pf-chip pf-chip--ok" title="Después de la consulta, según criterio del médico: constancia de asistencia y certificado médico, con código de verificación.">Emite certificados médicos</span>
        @if ($pcIncap)
            <span class="pf-chip pf-chip--ok" title="Después de la consulta, según criterio del médico, con código de verificación.">Incapacidades médicas</span>
        @endif
    </div>
@endif
