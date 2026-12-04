{{-- consentimientos-base: aviso (no bloquea) para quien aún no ha aceptado los Términos / Política vigentes. --}}
@if (auth()->check() && \App\Support\TermsAcceptance::needsAcceptance(auth()->user()))
    <div style="margin:1rem 1rem 0;padding:1rem 1.25rem;border:1px solid #fcd34d;background:#fffbeb;border-radius:.75rem;color:#78350f;">
        <p style="margin:0 0 .35rem;font-weight:700;font-size:.95rem;">Falta tu aceptación de los Términos y la Política de Privacidad</p>
        <p style="margin:0 0 .75rem;font-size:.875rem;line-height:1.45;">
            Para tener tu cuenta al día, léelos y acéptalos:
            <a href="{{ route('terms.show') }}" target="_blank" rel="noopener" style="color:#1d4ed8;text-decoration:underline;font-weight:600;">Términos de Servicio</a>
            y
            <a href="{{ route('privacy.show') }}" target="_blank" rel="noopener" style="color:#1d4ed8;text-decoration:underline;font-weight:600;">Política de Privacidad y Tratamiento de Datos</a>.
        </p>
        <form method="POST" action="{{ route('terms.accept') }}" style="margin:0;">
            @csrf
            <button type="submit" style="background:#1F6E63;color:#fff;border:0;border-radius:.5rem;padding:.5rem 1rem;font-size:.875rem;font-weight:600;cursor:pointer;">
                Acepto los Términos y la Política de Privacidad
            </button>
        </form>
    </div>
@endif
