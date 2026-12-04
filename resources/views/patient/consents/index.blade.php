@php
$breadcrumbs = [
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Mis consentimientos',
    ]
];
$needsTerms = \App\Support\TermsAcceptance::needsAcceptance($user);
$fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->timezone('America/Bogota')->isoFormat('D MMM YYYY · h:mm a') : '—';
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="py-8 px-4 space-y-6">

        <div>
            <h1 class="text-2xl font-bold text-gray-900">Mis consentimientos</h1>
            <p class="text-sm text-gray-500">
                Aquí ves qué has aceptado en OpenDoctor y cuándo. Lo que autorizaste para una consulta (por ejemplo, grabarla para transcribirla con IA) también queda aquí, y puedes retirarlo cuando quieras.
            </p>
        </div>

        @if (session('status'))
            <div style="padding:.75rem 1rem;border:1px solid #6ee7b7;background:#ecfdf5;color:#065f46;border-radius:.75rem;font-size:.875rem;">{{ session('status') }}</div>
        @endif

        {{-- Términos y política --}}
        <div class="bg-white border rounded-xl shadow-sm p-5 space-y-3">
            <h2 class="text-base font-bold text-gray-900">Términos de Servicio y Política de Privacidad</h2>
            @if ($needsTerms)
                <p class="text-sm text-gray-700">Todavía no tenemos registrada tu aceptación de la versión vigente.</p>
                <form method="POST" action="{{ route('terms.accept') }}" style="margin:0;">
                    @csrf
                    <button type="submit" style="background:#1F6E63;color:#fff;border:0;border-radius:.5rem;padding:.5rem 1rem;font-size:.875rem;font-weight:600;cursor:pointer;">
                        Acepto los Términos y la Política de Privacidad
                    </button>
                </form>
            @else
                <p class="text-sm text-gray-700">
                    Aceptados el <strong>{{ $fmt($user->terms_accepted_at) }}</strong> (versión {{ $user->terms_version }}).
                </p>
            @endif
            <p class="text-sm text-gray-500">
                Léelos cuando quieras:
                <a href="{{ route('terms.show') }}" target="_blank" rel="noopener" style="color:#1d4ed8;text-decoration:underline;font-weight:600;">Términos de Servicio</a>
                ·
                <a href="{{ route('privacy.show') }}" target="_blank" rel="noopener" style="color:#1d4ed8;text-decoration:underline;font-weight:600;">Política de Privacidad</a>
            </p>
            @if ($history->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full table-auto">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Versión</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Dónde</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($history as $h)
                                <tr>
                                    <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-700">{{ $fmt($h->accepted_at) }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-700">{{ $h->version }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-700">{{ $h->source === 'aviso' ? 'Aviso en tu panel' : ($h->source === 'registro' ? 'Al crear tu cuenta' : '—') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Autorizaciones específicas --}}
        <div>
            <h2 class="text-base font-bold text-gray-900 mb-2">Autorizaciones específicas</h2>
            <div class="bg-white border rounded-xl shadow-sm overflow-x-auto">
                <table class="min-w-full table-auto">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Autorización</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cómo se dio</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Estado</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($consents as $c)
                            <tr>
                                <td class="px-6 py-4 text-sm font-semibold text-gray-900">
                                    {{ \App\Services\Consents\ConsentService::label($c->type) }}
                                    @if ($c->doctor?->user?->name)
                                        <div class="text-xs font-normal text-gray-500">Profesional: {{ $c->doctor->user->name }}</div>
                                    @endif
                                    @if ($c->appointment?->reference)
                                        <div class="text-xs font-normal text-gray-500">Cita: {{ $c->appointment->reference }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">{{ $fmt($c->signed_at) }}</td>
                                <td class="px-6 py-4 text-sm text-gray-700">{{ \App\Services\Consents\ConsentService::grantedLabel($c->granted_by) }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    @if ($c->revoked_at)
                                        <span style="background:#f1f5f9;color:#475569;border-radius:.375rem;padding:.2rem .5rem;font-size:.75rem;font-weight:600;">Retirada el {{ $fmt($c->revoked_at) }}</span>
                                    @else
                                        <span style="background:#d1fae5;color:#065f46;border-radius:.375rem;padding:.2rem .5rem;font-size:.75rem;font-weight:600;">Vigente</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    @if (! $c->revoked_at)
                                        <form method="POST" action="{{ route('patient.consents.revoke', $c) }}" style="margin:0;" onsubmit="return confirm('¿Retirar esta autorización?');">
                                            @csrf
                                            <button type="submit" style="background:#fff;color:#b91c1c;border:1px solid #fca5a5;border-radius:.5rem;padding:.35rem .75rem;font-size:.8125rem;font-weight:600;cursor:pointer;">Retirar</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    Todavía no has dado autorizaciones específicas. Cuando un profesional te pida una, quedará registrada aquí.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{-- REVISAR CON ABOGADO: alcance exacto del retiro (qué pasa con grabaciones y transcripciones ya hechas). --}}
            <p class="text-xs text-gray-500 mt-2">
                Retirar una autorización vale desde ese momento y deja constancia de las fechas. Si quieres que eliminemos algún dato o grabación, escríbenos desde el
                <a href="{{ \Illuminate\Support\Facades\Route::has('contact.show') ? route('contact.show') : url('/contact') }}" style="color:#1d4ed8;text-decoration:underline;">formulario de contacto</a>.
            </p>
        </div>
    </div>
</x-admin-layout>
