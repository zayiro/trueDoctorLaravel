@component('mail::message')
# Los SMS no se están enviando

Ningún proveedor de SMS pudo enviar un mensaje.
@if (count($providers) > 0)
Proveedores intentados: **{{ implode(', ', $providers) }}**.
@endif

**Qué revisar**

- El saldo y el estado de la cuenta en el proveedor (una cuenta sin fondos o suspendida rechaza todos los envíos).
- Que las llaves del proveedor sigan vigentes.
- En `storage/logs`, buscar «Error enviando SMS».

Mientras no se resuelva, no saldrán los recordatorios de citas ni los avisos de vencimiento de plan por SMS.

Para no llenarte el correo, no volveremos a avisar durante las próximas {{ $hours }} horas.
@endcomponent
