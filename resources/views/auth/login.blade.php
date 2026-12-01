<x-guest-layout
    meta_title="Iniciar sesión | OpenDoctorOnline"
    meta_description="Inicia sesión en OpenDoctor para gestionar tus citas, tu historial o tu consulta como paciente, especialista o clínica."
    meta_robots="noindex, follow"
>
    <style>
        html,body{overflow-x:clip}
        .lg-wrap{position:relative;left:50%;width:100vw;margin-left:-50vw;background:#F8FAFC;font-family:'Figtree',ui-sans-serif,system-ui,sans-serif;color:#1E293B;overflow-x:clip;min-height:70vh}
        .lg-hero{background:linear-gradient(135deg,#103144 0%,#176081 55%,#2276A2 100%);border-radius:0 0 50% 50% / 0 0 100px 100px;padding:40px 24px 130px;text-align:center;color:#fff}
        .lg-logo{width:88px;height:88px;border-radius:9999px;background:#fff;padding:4px;box-shadow:0 10px 30px rgba(0,0,0,.25);margin:0 auto 16px;object-fit:cover;display:block}
        .lg-h1{font-size:clamp(26px,4.5vw,40px);line-height:1.1;font-weight:900;margin:0 0 10px}
        .lg-sub{font-size:clamp(14px,2vw,16px);color:#D6EEF5;max-width:520px;margin:0 auto 16px;font-weight:500}
        .lg-chips{display:flex;gap:8px;justify-content:center;flex-wrap:wrap}
        .lg-chip{font-size:12px;font-weight:700;letter-spacing:.04em;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.3);border-radius:9999px;padding:5px 14px}
        .lg-card{max-width:440px;margin:-84px auto 0;background:#fff;border-radius:24px;box-shadow:0 14px 40px rgba(15,23,42,.14);padding:32px 28px;position:relative}
        .lg-title{font-size:20px;font-weight:800;color:#0F172A;margin:0 0 4px}
        .lg-note{font-size:14px;color:#64748B;margin:0 0 20px}
        .lg-msg{border-radius:14px;padding:12px 14px;font-size:14px;font-weight:600;margin-bottom:16px;display:flex;gap:10px;align-items:flex-start;justify-content:space-between}
        .lg-ok{background:#ECFDF5;border:1px solid #A7F3D0;color:#065F46}
        .lg-err{background:#FEF2F2;border:1px solid #FECACA;color:#991B1B}
        .lg-err ul{margin:0;padding-left:18px;font-weight:500}
        .lg-msg button{background:none;border:0;cursor:pointer;font-size:20px;line-height:1;color:inherit}
        .lg-label{display:block;font-size:14px;font-weight:700;color:#334155;margin-bottom:6px}
        .lg-input{display:block;width:100%;height:48px;border:1px solid #CBD5E1;border-radius:12px;padding:0 14px;font-size:15px;background:#fff;color:#0F172A;box-sizing:border-box}
        .lg-input:focus{outline:none;border-color:#2276A2;box-shadow:0 0 0 3px rgba(34,118,162,.2)}
        .lg-pass{position:relative}
        .lg-pass .lg-input{padding-right:46px}
        .lg-eye{position:absolute;top:0;bottom:0;right:0;width:46px;display:flex;align-items:center;justify-content:center;background:none;border:0;color:#94A3B8;cursor:pointer}
        .lg-eye:hover{color:#176081}
        .lg-eye svg{width:20px;height:20px}
        .lg-row{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:16px 0 20px;flex-wrap:wrap}
        .lg-rem{display:flex;align-items:center;gap:8px;font-size:14px;color:#475569;cursor:pointer}
        .lg-rem input{width:16px;height:16px;border-radius:4px;accent-color:#176081}
        .lg-forgot{font-size:14px;font-weight:600;color:#176081;text-decoration:none}
        .lg-forgot:hover{text-decoration:underline}
        .lg-btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;height:50px;border:0;border-radius:9999px;background:#176081;color:#fff;font-size:15px;font-weight:800;cursor:pointer;transition:background .2s}
        .lg-btn:hover{background:#103144}
        .lg-btn:disabled{opacity:.7;cursor:wait}
        .lg-btn svg{width:18px;height:18px}
        .lg-reg{text-align:center;font-size:14.5px;color:#64748B;margin:22px 0 0;padding-top:18px;border-top:1px solid #E2E8F0}
        .lg-reg a{color:#047857;font-weight:800;text-decoration:none}
        .lg-reg a:hover{text-decoration:underline}
        .lg-after{text-align:center;font-size:13px;color:#64748B;max-width:440px;margin:18px auto 0;padding:0 20px 48px}
        @media (max-width:560px){
            .lg-hero{border-radius:0 0 50% 50% / 0 0 50px 50px;padding:32px 20px 120px}
            .lg-card{margin:-84px 16px 0;padding:26px 20px}
        }
    </style>

    <div class="lg-wrap">
        <section class="lg-hero">
            <a href="/" title="OpenDoctorOnline"><img src="{{ asset('images/logoAuth.jpg') }}" alt="OpenDoctorOnline" class="lg-logo" width="88" height="88"></a>
            <h1 class="lg-h1">Conectando salud en tiempo real</h1>
            <p class="lg-sub">Inicia sesión para gestionar y administrar la información en <strong>opendoctor.online</strong></p>
            <div class="lg-chips">
                <span class="lg-chip">Pacientes</span>
                <span class="lg-chip">Especialistas</span>
                <span class="lg-chip">Clínicas</span>
            </div>
        </section>

        <div class="lg-card">
            <h2 class="lg-title">Bienvenido de nuevo</h2>
            <p class="lg-note">Ingresa con tu correo y contraseña.</p>

            @session('status')
                <div class="lg-msg lg-ok" role="status"><span>{{ $value }}</span></div>
            @endsession

            @if (session('success'))
                <div id="alert-success" class="lg-msg lg-ok" role="alert">
                    <span>{{ session('success') }}</span>
                    <button type="button" aria-label="Cerrar" onclick="document.getElementById('alert-success').remove()">&times;</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="lg-msg lg-err" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" x-data="{ showPass: false, loading: false }" @submit="loading = true">
                @csrf

                <div>
                    <label for="email" class="lg-label">{{ __('Email') }}</label>
                    <input id="email" class="lg-input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                </div>

                <div style="margin-top:16px">
                    <label for="password" class="lg-label">{{ __('Password') }}</label>
                    <div class="lg-pass">
                        <input id="password" class="lg-input" :type="showPass ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password">
                        <button type="button" class="lg-eye" @click="showPass = !showPass" aria-label="Mostrar u ocultar contraseña">
                            <svg x-show="showPass" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg x-show="!showPass" fill="none" viewBox="0 0 24 24" stroke="currentColor" x-cloak>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a10.025 10.025 0 014.132-5.411m0 0L4 3m1.37 1.37L21 21m-2.13-2.13l-1.37-1.37M9.88 9.88a3 3 0 104.24 4.24m-1.07-4.24L12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="lg-row">
                    <label for="remember_me" class="lg-rem">
                        <input id="remember_me" type="checkbox" name="remember">
                        <span>{{ __('Remember me') }}</span>
                    </label>
                    @if (Route::has('password.request'))
                        <a class="lg-forgot" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                    @endif
                </div>

                <button type="submit" class="lg-btn" :disabled="loading">
                    <svg x-show="loading" class="animate-spin" fill="none" viewBox="0 0 24 24" x-cloak>
                        <circle style="opacity:.25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path style="opacity:.75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span x-text="loading ? 'Validando...' : '{{ __('Log in') }}'">{{ __('Log in') }}</span>
                </button>
            </form>

            @if (Route::has('register.options'))
                <p class="lg-reg">¿Aún no tienes cuenta? <a href="{{ route('register.options') }}">Regístrate gratis</a></p>
            @endif
        </div>

        <p class="lg-after">Telemedicina y citas presenciales · Documentos médicos seguros · Reseñas verificadas</p>
    </div>
</x-guest-layout>
