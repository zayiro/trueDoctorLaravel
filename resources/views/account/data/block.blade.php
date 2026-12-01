{{-- «Descargar mis datos»: va dentro de la sección «Eliminar mi cuenta» del perfil (se incluye desde account/deletion/section). --}}
@php
    $dxUser = auth()->user();
    $dxShow = $dxUser && in_array($dxUser->role, ['patient', 'doctor', 'clinic'], true);
    $dxErr = isset($errors) ? $errors->getBag('export') : new \Illuminate\Support\MessageBag();
    $dxText = match ($dxUser?->role) {
        'patient' => 'Tu perfil, tus citas, tus certificados y tu historia clínica, en un archivo ZIP con PDFs.',
        'doctor' => 'Tu perfil profesional, un resumen de tus citas (sin datos de pacientes), tus certificados emitidos y tus pagos, en un PDF.',
        'clinic' => 'El perfil de tu clínica, tu equipo, tus sedes, un resumen de citas (sin datos de pacientes) y tus pagos, en un PDF.',
        default => '',
    };
@endphp
@if ($dxShow)
    <div class="mb-6 max-w-xl rounded-md border border-gray-200 bg-gray-50 p-4">
        <p class="text-sm font-semibold text-gray-800">Descarga una copia de tus datos</p>
        <p class="mt-1 text-sm text-gray-600">
            {{ $dxText }}
            Puedes hacerlo cuando quieras, antes o después de pedir la eliminación. La preparamos en el momento y no guardamos copia en nuestros servidores.
        </p>
        <p class="mt-1 text-xs text-gray-500">Contiene información sensible: guárdala en un lugar seguro.</p>

        <form method="POST" action="{{ route('account.data.export') }}" class="mt-3">
            @csrf
            <label for="dx-pass" class="block text-sm font-medium text-gray-700">Tu contraseña (para confirmar que eres tú)</label>
            <x-input id="dx-pass" type="password" name="password" class="mt-1 block w-3/4" autocomplete="current-password" required />
            @if ($dxErr->has('password'))<p class="mt-1 text-sm text-red-600">{{ $dxErr->first('password') }}</p>@endif
            <div class="mt-3">
                <x-secondary-button type="submit">Descargar mis datos</x-secondary-button>
            </div>
        </form>
    </div>
@endif
