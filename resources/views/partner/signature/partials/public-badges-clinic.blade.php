{{--
Insignias de certificados en la ficha pública de la CLÍNICA. Solo emiten <span> (van dentro de .pf-chips).
La firma pertenece al médico, no a la clínica: por eso el texto dice «con los médicos del equipo» y
el tooltip aclara que depende del médico que atienda. Solo salen si al menos un médico aprobado y activo
del equipo realmente puede emitir. Variable: $clinic.
--}}
@php
    $pcCert = false; $pcIncap = false;
    try {
        if (($clinic ?? null) instanceof \App\Models\Clinic) {
            $pcSvc = app(\App\Services\Certificates\DoctorSignature::class);
            $pcDocs = $clinic->doctors()
                ->where('clinic_doctor.status', 'approved')
                ->where('doctors.validation_status', 'approved')
                ->where('doctors.active', true)
                ->limit(60)->get();
            $pcOrg = filled(trim((string) $clinic->nit)) && filled(trim((string) $clinic->reps_code));
            foreach ($pcDocs as $pcD) {
                if (! filled($pcD->medical_license) || ! $pcSvc->has($pcD)) { continue; }
                $pcCert = true;
                if ($pcOrg && $pcD->hasValidRethus()) { $pcIncap = true; break; }
            }
        }
    } catch (\Throwable $pcE) { report($pcE); $pcCert = false; $pcIncap = false; }
@endphp
@if ($pcCert)
    <span class="pf-chip pf-chip--ok" title="Depende del médico que te atienda. Después de la consulta, según su criterio, puede emitir constancia de asistencia y certificado médico, con código de verificación.">Certificados médicos con los médicos del equipo</span>
@endif
@if ($pcIncap)
    <span class="pf-chip pf-chip--ok" title="Depende del médico que te atienda y de su criterio. Se emiten con código de verificación.">Incapacidades médicas</span>
@endif
