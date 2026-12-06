@component('mail::message')
# Hola{{ $doctorName !== '' ? ', ' . $doctorName : '' }}

@if($kind === 'approved')
Tu publicación **{{ $publicationTitle }}** ya fue revisada y está publicada en OpenDoctor. Ahora cualquier persona puede encontrarla y leerla.

@component('mail::button', ['url' => $url])
Ver mi publicación
@endcomponent
@else
Revisamos tu publicación **{{ $publicationTitle }}** y por ahora no la pudimos publicar. Este es el motivo:

> {{ $reason }}

Puedes corregirla y volver a enviarla: la revisaremos de nuevo.

@component('mail::button', ['url' => $url])
Corregir mi publicación
@endcomponent
@endif

Gracias por compartir lo que sabes,<br>
El equipo de {{ config('app.name') }}
@endcomponent
