@php
    // BORRADOR para revisión de abogado. Los plazos salen de los ajustes del admin.
    $days = $days ? implode(', ', $days) : null;
    $secs = [
        ['Qué es este servicio', [
            'Puedes escribir una pregunta de salud y recibir la respuesta de un médico de la especialidad que elijas. Las respuestas son <strong>informativas</strong>: no son una consulta médica, no confirman diagnósticos, no recetan y no indican dosis de medicamentos.',
        ]],
        ['Emergencias', [
            'Si tú o alguien cerca tiene una urgencia, no uses este servicio: llama a la línea de emergencias o acude de inmediato a urgencias.',
        ]],
        ['Tu correo y la verificación', [
            'Te pedimos el correo para confirmar que la pregunta es tuya y para avisarte la respuesta. No se muestra públicamente. Si no confirmas tu correo en ' . $hours . ' ' . ($hours === 1 ? 'hora' : 'horas') . ', la pregunta se elimina.',
        ]],
        ['Qué se publica', [
            // REVISAR CON ABOGADO: publicación de la pregunta y la respuesta, y retiro de contenido.
            'Tu pregunta puede publicarse, junto con la respuesta del médico, <strong>sin tu nombre ni tu correo</strong>, para ayudar a otras personas. Revisamos que no contenga datos que te identifiquen; aun así, no escribas tu nombre, teléfono, documento ni dirección.',
        ]],
        ['Datos de salud', [
            // REVISAR CON ABOGADO: tratamiento de datos sensibles, finalidad, encargados y transferencia internacional (Ley 1581 de 2012).
            'Lo que cuentas sobre tu salud es un dato sensible. Lo usamos solo para que un profesional pueda responderte y para publicarlo de forma anónima. Tratamos tus datos conforme a nuestra <a href="' . route('privacy.show') . '" class="text-blue-700 underline">Política de Privacidad</a>.',
        ]],
        ['Seguimiento (opcional)', [
            // REVISAR CON ABOGADO: autorización expresa, previa y separada para comunicaciones comerciales y de seguimiento; baja en cada mensaje.
            'Si lo marcas, podemos escribirte para hacerte seguimiento y avisarte de médicos que te puedan ayudar' . ($days ? ' (a los ' . $days . ' días de confirmar tu pregunta)' : '') . '. Esos mensajes no mencionan el tema de tu pregunta y llevan un enlace para darte de baja. No es obligatorio y no afecta la respuesta a tu pregunta.',
        ]],
    ];
@endphp
<x-guest-layout meta_title="Términos de las preguntas | OpenDoctor" meta_description="Condiciones del servicio de preguntas a médicos de OpenDoctor." meta_robots="noindex,follow">
    <main class="bg-gradient-to-b from-slate-50 to-white">
        <div class="mx-auto max-w-3xl px-4 py-12">
            <h1 class="text-3xl font-black text-slate-900">Términos de las preguntas</h1>
            <p class="mt-1 text-sm text-slate-500">Versión {{ $version }}</p>
            <div class="mt-8 space-y-6">
                @foreach ($secs as [$title, $paragraphs])
                    <section>
                        <h2 class="text-lg font-bold text-slate-900">{{ $title }}</h2>
                        @foreach ($paragraphs as $p)
                            <p class="mt-2 text-sm leading-6 text-slate-700">{!! $p !!}</p>
                        @endforeach
                    </section>
                @endforeach
            </div>
        </div>
    </main>
</x-guest-layout>
