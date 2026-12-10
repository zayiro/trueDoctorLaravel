@component('mail::message')
# Terminó tu {{ $planName }} de cortesía

Hola {{ $userName }},

El {{ $planName }} que OpenDoctor te había activado sin costo terminó.

@if ($keptUntil)
Conservas tu plan actual hasta el **{{ $keptUntil }}** por el periodo que ya tenías.
@else
Tu cuenta pasó al **{{ $freeName ?? 'plan gratuito' }}**. Tu información y tu historial siguen intactos: no se borró nada.
@endif

@if ($addressesOff > 0)
- Se desactivaron {{ $addressesOff }} {{ $addressesOff === 1 ? 'sede' : 'sedes' }} que superan lo incluido en tu plan actual.
@endif
@if ($doctorsOff > 0)
- Se pausaron {{ $doctorsOff }} {{ $doctorsOff === 1 ? 'especialista' : 'especialistas' }} que superan lo incluido en tu plan actual.
@endif

Cuando quieras, puedes volver a un plan de pago desde tu cuenta.

@component('mail::button', ['url' => $accountUrl])
Ir a mi cuenta
@endcomponent
@endcomponent
