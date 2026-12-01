{{--
Sección «Eliminar mi cuenta» del perfil (reemplaza el botón de borrar de Jetstream).
El usuario no borra su cuenta: envía una solicitud que queda en espera y ejecuta un administrador.
--}}
@php
    $adUser = auth()->user();
    $adReq = $adUser
        ? \App\Models\AccountDeletionRequest::query()->where('user_id', $adUser->id)->where('status', 'pending')->latest('id')->first()
        : null;
    $adDays = \App\Models\AccountDeletionRequest::graceDays();
    $adErr = isset($errors) ? $errors->getBag('deletion') : new \Illuminate\Support\MessageBag();
    $adIsAdmin = $adUser && $adUser->role === 'admin';
@endphp
<x-action-section>
    <x-slot name="title">
        Eliminar mi cuenta
    </x-slot>

    <x-slot name="description">
        Pide que eliminemos tu cuenta.
    </x-slot>

    <x-slot name="content">
        @if (session('deletion_status'))
            <div class="mb-4 rounded-md bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">{{ session('deletion_status') }}</div>
        @endif

        @include('account.data.block')

        @if ($adIsAdmin)
            <div class="max-w-xl text-sm text-gray-600">
                Las cuentas de administrador no se eliminan desde aquí.
            </div>
        @elseif ($adReq)
            <div class="max-w-xl text-sm text-gray-600">
                <p class="font-semibold text-gray-800">Tu solicitud está en espera.</p>
                <p class="mt-2">
                    La enviaste el {{ $adReq->requested_at?->locale('es')->translatedFormat('j \d\e F \d\e Y') }}.
                    El administrador de OpenDoctor la revisa a partir del {{ $adReq->scheduled_for?->locale('es')->translatedFormat('j \d\e F \d\e Y') }}.
                    Mientras tanto tu cuenta sigue funcionando normalmente.
                </p>
                <p class="mt-2">¿Cambiaste de opinión? Puedes cancelarla cuando quieras.</p>
            </div>

            <form method="POST" action="{{ route('account.deletion.cancel') }}" class="mt-5">
                @csrf
                <x-secondary-button type="submit">Cancelar mi solicitud</x-secondary-button>
            </form>
        @else
            <div class="max-w-xl text-sm text-gray-600">
                <p class="font-semibold text-gray-800">¿Quieres eliminar tu usuario?</p>
                <p class="mt-2">
                    Al enviar la solicitud avisamos al administrador de OpenDoctor, que la revisa y la ejecuta.
                    Queda en espera {{ $adDays }} días: durante ese tiempo tu cuenta sigue funcionando y puedes cancelar cuando quieras.
                    Pasado ese plazo, eliminamos tu cuenta.
                </p>
                <p class="mt-2">
                    Algunos datos (por ejemplo historia clínica, certificados médicos, citas y registros de pagos) podemos estar obligados a conservarlos.
                    Si es tu caso, desactivamos tu cuenta y te lo explicamos por correo.
                </p>
            </div>

            <form method="POST" action="{{ route('account.deletion.request') }}" class="mt-5 max-w-xl">
                @csrf

                <label for="ad-reason" class="block text-sm font-medium text-gray-700">Motivo (opcional)</label>
                <textarea id="ad-reason" name="reason" rows="2" maxlength="1000" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">{{ old('reason') }}</textarea>
                @if ($adErr->has('reason'))<p class="mt-1 text-sm text-red-600">{{ $adErr->first('reason') }}</p>@endif

                <label for="ad-pass" class="block mt-4 text-sm font-medium text-gray-700">Tu contraseña (para confirmar que eres tú)</label>
                <x-input id="ad-pass" type="password" name="password" class="mt-1 block w-3/4" autocomplete="current-password" required />
                @if ($adErr->has('password'))<p class="mt-1 text-sm text-red-600">{{ $adErr->first('password') }}</p>@endif

                <div class="mt-5">
                    <x-danger-button type="submit">Enviar solicitud</x-danger-button>
                </div>
            </form>
        @endif
    </x-slot>
</x-action-section>
