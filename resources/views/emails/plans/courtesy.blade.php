@component('mail::message')
# Tu {{ $planName }} ya está activo

Hola {{ $userName }},

En OpenDoctor activamos para ti el **{{ $planName }}** sin ningún costo. Ya puedes usar todo lo que incluye.

@component('mail::table')
| Detalle | |
|:--|--:|
| Plan | {{ $planName }} |
| Valor | $0 COP (cortesía de OpenDoctor) |
| Duración | {{ $period }} |
| Activo hasta | {{ $endsAt }} |
@endcomponent

Antes de que termine te avisaremos por correo. Si quieres continuar con el plan, podrás renovarlo desde tu perfil en los últimos {{ $renewDays }} días y el tiempo nuevo se suma al final del que te queda.

@component('mail::button', ['url' => $profileUrl])
Ver mi plan
@endcomponent
@endcomponent
