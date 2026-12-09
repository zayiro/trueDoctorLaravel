{{-- Bloque «Completa tu perfil» del correo de bienvenida del paciente. Reutilizable por los recordatorios. --}}
@php $ppAi = \App\Services\Patients\PatientProfileSettings::aiReportAnnounced(); @endphp
<div class="patient-profile-mail" style="background-color:#eef2ff;border:1px solid #c7d2fe;border-radius:8px;padding:20px;margin:25px 0;">
    <h4 style="margin:0 0 10px 0;color:#3730a3;font-size:16px;">Tu perfil de salud, tu mejor aliado</h4>
    @if ($ppAi)
        <p style="margin:0 0 12px 0;font-size:15px;color:#312e81;">Si completas tu información clínica en tu panel lo más que puedas (alergias, medicamentos, cirugías, antecedentes familiares y tus exámenes), nuestra <strong>inteligencia artificial puede preparar un informe completo</strong> de tu perfil. Lo verás en tu panel y se compartirá con los médicos que te han atendido o te van a atender a través de tus citas.</p>
        <p style="margin:0 0 12px 0;font-size:15px;color:#312e81;">Así tu médico tiene un panorama de tu salud desde el primer minuto y tú llegas a la consulta con más claridad y poder de decisión. Tú decides qué compartir y puedes cambiarlo cuando quieras.</p>
    @else
        <p style="margin:0 0 12px 0;font-size:15px;color:#312e81;">Si completas tu información clínica en tu panel lo más que puedas (alergias, medicamentos, cirugías, antecedentes familiares y tus exámenes), tu médico tendrá un <strong>panorama completo de tu salud</strong> desde el primer minuto de la consulta, y tú llegarás con más claridad y poder de decisión.</p>
    @endif
    <p style="margin:0 0 14px 0;font-size:14px;color:#4338ca;">Toma pocos minutos. Si no tienes alergias, cirugías u otro dato, basta con marcar «No tengo ninguna».</p>
    <div style="text-align:center;">
        <a href="{{ route('admin.dashboard') }}" target="_blank" style="display:inline-block;padding:12px 24px;background-color:#4f46e5;color:#ffffff;border-radius:6px;text-decoration:none;font-weight:bold;">Completar mi perfil de salud</a>
    </div>
</div>
