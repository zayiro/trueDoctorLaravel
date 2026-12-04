<x-guest-layout
    meta_title="Crear Cuenta Gratis | Únete a OpenDoctorOnline"
    meta_description="Regístrate gratis en OpenDoctor. Elige tu perfil como Paciente para agendar citas y gestionar tu historial, o como Doctor para digitalizar tu agenda y consultas, o como Clínica para administrar tu centro médico y tus especialistas"
>
    <style>
        html,body{overflow-x:clip}
        .rg-ai{display:inline-flex;align-items:center;gap:8px;margin-top:22px;background:#fff;color:#103144;font-weight:700;font-size:14.5px;border-radius:9999px;padding:10px 18px;box-shadow:0 8px 22px rgba(0,0,0,.2)}
        .rg-ai svg{width:18px;height:18px;color:#2276A2;flex:none}
        .rg-wrap{position:relative;left:50%;width:100vw;margin-left:-50vw;background:#F8FAFC;font-family:'Figtree',ui-sans-serif,system-ui,sans-serif;color:#1E293B;overflow-x:clip}
        .rg-hero{background:linear-gradient(135deg,#103144 0%,#176081 55%,#2276A2 100%);border-radius:0 0 50% 50% / 0 0 110px 110px;padding:56px 24px 150px;text-align:center;color:#fff}
        .rg-logo{width:104px;height:104px;border-radius:9999px;background:#fff;padding:4px;box-shadow:0 10px 30px rgba(0,0,0,.25);margin:0 auto 20px;object-fit:cover;display:block}
        .rg-chip{display:inline-block;font-size:12px;font-weight:700;letter-spacing:.08em;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.3);border-radius:9999px;padding:6px 14px;margin-bottom:16px}
        .rg-h1{font-size:clamp(30px,5vw,48px);line-height:1.1;font-weight:900;margin:0 0 14px}
        .rg-sub{font-size:clamp(15px,2vw,18px);color:#D6EEF5;max-width:560px;margin:0 auto;font-weight:500}
        .rg-main{max-width:1040px;margin:-96px auto 0;padding:0 20px 48px;position:relative}
        .rg-alert{background:#EFF6FF;border:1px solid #DBEAFE;color:#1E3A8A;border-radius:16px;padding:12px 16px;margin-bottom:16px;font-size:14px;font-weight:500;display:flex;gap:12px;align-items:center;justify-content:space-between}
        .rg-alert button{background:none;border:0;cursor:pointer;font-size:20px;line-height:1;color:#1E3A8A}
        .rg-row{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1.3fr) auto;gap:24px;align-items:center;background:#fff;border:2px solid transparent;border-radius:24px;padding:28px 28px;margin-bottom:16px;text-decoration:none;color:inherit;box-shadow:0 4px 18px rgba(15,23,42,.08);transition:all .25s;position:relative}
        .rg-row:hover{transform:translateY(-2px);box-shadow:0 14px 32px rgba(15,23,42,.14);border-color:#2276A2}
        .rg-row.rg-main-opt{border-color:#176081}
        .rg-badge{position:absolute;top:-12px;left:28px;background:#f54a00;color:#fff;font-size:11px;font-weight:700;border-radius:9999px;padding:4px 12px}
        .rg-id{display:flex;gap:16px;align-items:flex-start}
        .rg-ico{flex:none;width:56px;height:56px;border-radius:16px;display:flex;align-items:center;justify-content:center}
        .rg-ico svg{width:28px;height:28px}
        .rg-t{font-size:20px;font-weight:800;color:#0F172A;margin:0 0 4px}
        .rg-d{font-size:14px;color:#475569;margin:0;line-height:1.45}
        .rg-ul{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:1fr 1fr;gap:8px 16px}
        .rg-ul li{display:flex;gap:8px;align-items:flex-start;font-size:13.5px;color:#475569;line-height:1.35}
        .rg-ck{flex:none;width:16px;height:16px;margin-top:1px;color:#047857}
        .rg-ul li.rg-wide{grid-column:1/-1}
        .rg-cta{display:inline-block;white-space:nowrap;font-size:14px;font-weight:700;border-radius:9999px;padding:12px 20px;background:#CCFBF1;color:#115E59;transition:all .2s}
        .rg-row:hover .rg-cta{background:#115E59;color:#fff}
        .rg-cta.rg-solid{background:#176081;color:#fff}
        .rg-row:hover .rg-cta.rg-solid{background:#103144}
        .rg-trust{display:flex;flex-wrap:wrap;gap:12px 28px;justify-content:center;margin:28px 0 8px;font-size:13.5px;font-weight:600;color:#475569}
        .rg-trust span{display:inline-flex;gap:8px;align-items:center}
        .rg-foot{text-align:center;font-size:14.5px;color:#64748B;margin-top:30px;line-height:1.9}
        .rg-foot a{color:#176081;font-weight:700;text-decoration:none}
        .rg-foot a:hover{text-decoration:underline}
        @media (max-width:860px){
            .rg-row{grid-template-columns:1fr;gap:16px;padding:22px 20px}
            .rg-cta{display:block;text-align:center}
            .rg-hero{border-radius:0 0 50% 50% / 0 0 56px 56px;padding:40px 20px 130px}
            .rg-badge{left:20px}
        }
        @media (max-width:480px){ .rg-ul{grid-template-columns:1fr} }
    </style>

    @php
        $rgCheck = '<svg class="rg-ck" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>';
    @endphp

    <div class="rg-wrap">
        <section class="rg-hero">
            <img src="{{ asset('images/logoAuth.jpg') }}" alt="OpenDoctor" class="rg-logo" width="104" height="104">
            <span class="rg-chip">REGÍSTRATE EN OPENDOCTORONLINE</span>
            <h1 class="rg-h1">Tu salud digital empieza aquí</h1>
            <p class="rg-sub">Elige cómo vas a usar OpenDoctorOnline. Crear tu cuenta es gratis y toma solo unos minutos.</p>
            <div class="rg-ai">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l1.9 5.6L19.5 9.5l-5.6 1.9L12 17l-1.9-5.6L4.5 9.5l5.6-1.9L12 2zM19 14l.9 2.6 2.6.9-2.6.9L19 21l-.9-2.6-2.6-.9 2.6-.9L19 14z"/></svg>
                <span>Empieza a usar la Inteligencia Artificial en la salud</span>
            </div>
        </section>

        <main class="rg-main">
            @if (session('info'))
                <div id="alert-info" class="rg-alert" role="alert">
                    <span>{{ session('info') }}</span>
                    <button type="button" aria-label="Cerrar" onclick="document.getElementById('alert-info').remove()">&times;</button>
                </div>
            @endif

            {{-- Paciente --}}
            <a href="{{ route('register') }}" class="rg-row rg-main-opt">
                <span class="rg-badge">Empieza aquí</span>
                <div class="rg-id">
                    <div class="rg-ico" style="background:#DBEAFE;color:#2563EB">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </div>
                    <div>
                        <h2 class="rg-t">Soy Paciente</h2>
                        <p class="rg-d">Busca doctores, agenda citas y gestiona tu historial médico.</p>
                    </div>
                </div>
                <ul class="rg-ul">
                    <li>{!! $rgCheck !!}<span>Reserva citas en segundos</span></li>
                    <li>{!! $rgCheck !!}<span>Telemedicina y citas presenciales</span></li>
                    <li>{!! $rgCheck !!}<span>Documentos médicos seguros</span></li>
                    <li>{!! $rgCheck !!}<span>Recordatorios automáticos</span></li>
                </ul>
                <span class="rg-cta rg-solid">Crear mi cuenta de paciente →</span>
            </a>

            {{-- Doctor --}}
            <a href="{{ route('partner.register') }}" class="rg-row">
                <div class="rg-id">
                    <div class="rg-ico" style="background:#D1FAE5;color:#059669">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                    </div>
                    <div>
                        <h2 class="rg-t">Soy Doctor</h2>
                        <p class="rg-d">Gestiona tu agenda, sedes y atiende a tus pacientes digitalmente.</p>
                    </div>
                </div>
                <ul class="rg-ul">
                    <li>{!! $rgCheck !!}<span>Perfil público en el buscador</span></li>
                    <li>{!! $rgCheck !!}<span>Agenda y citas online</span></li>
                    <li>{!! $rgCheck !!}<span>Historial de pacientes</span></li>
                    <li>{!! $rgCheck !!}<span>Reseñas verificadas</span></li>
                    {{-- chatmed-d --}}
                    @if (rescue(fn () => \App\Services\DoctorAi\DoctorAiSettings::enabled(), false))
                    <li class="rg-wide">{!! $rgCheck !!}<span>Asistente clínico IA durante la consulta, incluido en todos los planes</span></li>
                    @endif
                    <li class="rg-wide">{!! $rgCheck !!}<span>Notas clínicas en varios formatos: SOAP, DAP, pediatría, odontología, epicrisis y más</span></li>
                    <li class="rg-wide">{!! $rgCheck !!}<span>Dictado con IA en el plan Gold</span></li>
                </ul>
                <span class="rg-cta">Crear mi perfil profesional →</span>
            </a>

            {{-- Clínica --}}
            <a href="{{ route('clinic.register') }}" class="rg-row">
                <div class="rg-id">
                    <div class="rg-ico" style="background:#F3E8FF;color:#9333EA">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <div>
                        <h2 class="rg-t">Soy Centro Médico</h2>
                        <p class="rg-d">Administra a tus especialistas, tus servicios y los pacientes que atienden.</p>
                    </div>
                </div>
                <ul class="rg-ul">
                    <li>{!! $rgCheck !!}<span>Vincula a tus especialistas</span></li>
                    <li>{!! $rgCheck !!}<span>Sede virtual incluida; sedes físicas con plan Gold</span></li>
                    <li>{!! $rgCheck !!}<span>Directorio de pacientes atendidos</span></li>
                    <li>{!! $rgCheck !!}<span>Empieza gratis con el Plan Esencial</span></li>
                    {{-- chatmed-d --}}
                    @if (rescue(fn () => \App\Services\DoctorAi\DoctorAiSettings::enabled(), false))
                    <li class="rg-wide">{!! $rgCheck !!}<span>Asistente clínico IA para tus especialistas, incluido en todos los planes</span></li>
                    @endif
                    <li class="rg-wide">{!! $rgCheck !!}<span>Notas clínicas en varios formatos: SOAP, DAP, pediatría, odontología, epicrisis y más</span></li>
                    <li class="rg-wide">{!! $rgCheck !!}<span>Dictado con IA en el plan Gold</span></li>
                </ul>
                <span class="rg-cta">Registrar mi centro médico →</span>
            </a>

            <div class="rg-trust">
                <span>{!! $rgCheck !!}Telemedicina y citas presenciales</span>
                <span>{!! $rgCheck !!}Documentos médicos seguros</span>
                <span>{!! $rgCheck !!}Reseñas verificadas</span>
            </div>

            <p class="rg-foot">
                ¿Ya tienes cuenta? <a href="{{ route('login') }}">Iniciar sesión</a><br>
                Únete a la plataforma de salud digital que más crece en Colombia. Profesionales verificados incorporándose cada semana.
            </p>
        </main>
    </div>
</x-guest-layout>
