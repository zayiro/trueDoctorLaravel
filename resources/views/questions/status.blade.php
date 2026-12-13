<x-guest-layout meta_title="Tu pregunta | OpenDoctor" meta_robots="noindex,nofollow">
    <main class="bg-gradient-to-b from-slate-50 to-white">
        <div class="mx-auto max-w-2xl px-4 py-12">
            <h1 class="text-2xl font-black text-slate-900">Tu pregunta</h1>
            <p class="mt-1 text-sm text-slate-500">Para especialistas en {{ $question->specialty?->name ?? 'medicina' }} · enviada el {{ $question->created_at?->timezone('America/Bogota')->translatedFormat('j \d\e F \d\e Y') }}</p>

            @if (session('confirmed'))
                <div class="mt-5 flex items-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800" role="status">
                    <x-ui-icon name="check" class="h-4 w-4" /> ¡Listo! Confirmaste tu correo.
                </div>
            @endif
            @if ($errors->any())
                <div class="mt-5 flex items-start gap-2 rounded-2xl border border-red-100 bg-red-50 p-4 text-sm text-red-700" role="alert">
                    <x-ui-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                    <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            @if (!empty($urgent))
                <div class="mt-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
                    <x-ui-icon name="exclamation-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-red-600" />
                    <p><strong>Lo que describes podría ser una urgencia.</strong> No esperes la respuesta de un médico por aquí: llama {{ $emergency }} o ve ahora mismo a urgencias.</p>
                </div>
            @endif

            <div class="mt-6 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
                <p class="whitespace-pre-line text-sm text-slate-700">{{ $question->body }}</p>
            </div>

            <div class="mt-6 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
                @if ($question->isUnverified())
                    <p class="flex items-center gap-2 font-bold text-slate-900"><x-ui-icon name="clock" class="h-5 w-5 text-amber-600" /> Falta confirmar tu correo</p>
                    <p class="mt-1 text-sm text-slate-600">Confirma para que tu pregunta llegue a los médicos. Si no la confirmas, se borra sola {{ $question->expires_at?->timezone('America/Bogota')->diffForHumans() }}.</p>
                    <form method="POST" action="{{ route('questions.confirm', ['token' => $token]) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-md transition hover:bg-blue-700">
                            <x-ui-icon name="check" class="h-4 w-4" /> Confirmar mi pregunta
                        </button>
                    </form>
                    @if ($canResend)
                        <form method="POST" action="{{ route('questions.resend', ['token' => $token]) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="text-sm font-semibold text-blue-700 underline">Reenviarme el correo</button>
                        </form>
                    @endif
                @elseif ($question->status === 'approved' && count($answers) > 0)
                    <p class="flex items-center gap-2 font-bold text-slate-900"><x-ui-icon name="check" class="h-5 w-5 text-emerald-600" /> {{ count($answers) === 1 ? 'Tu pregunta ya tiene una respuesta' : 'Tu pregunta ya tiene ' . count($answers) . ' respuestas' }}</p>
                    <p class="mt-1 text-sm text-slate-600">Guarda este enlace si quieres volver a leerlas.</p>
                @elseif ($question->status === 'approved')
                    <p class="flex items-center gap-2 font-bold text-slate-900"><x-ui-icon name="check" class="h-5 w-5 text-emerald-600" /> Tu pregunta fue aprobada</p>
                    <p class="mt-1 text-sm text-slate-600">Ya está lista para que un especialista en {{ $question->specialty?->name ?? 'medicina' }} la responda. Te avisaremos por correo cuando tenga respuesta. Guarda este enlace si quieres volver a verla.</p>
                @elseif ($question->status === 'expired')
                    <p class="flex items-center gap-2 font-bold text-slate-900"><x-ui-icon name="clock" class="h-5 w-5 text-amber-600" /> Esta pregunta ya no está abierta</p>
                    <p class="mt-1 text-sm text-slate-600">Pasó el tiempo sin que un especialista la respondiera. Puedes <a href="{{ route('questions.index') }}" class="font-semibold text-blue-700 underline">hacer otra pregunta</a> cuando quieras.</p>
                @elseif ($question->status === 'rejected')
                    <p class="flex items-center gap-2 font-bold text-slate-900"><x-ui-icon name="exclamation-triangle" class="h-5 w-5 text-amber-600" /> No pudimos publicar tu pregunta</p>
                    <p class="mt-1 text-sm text-slate-600">Te escribimos al correo con el motivo. Puedes <a href="{{ route('questions.index') }}" class="font-semibold text-blue-700 underline">hacer otra pregunta</a> cuando quieras.</p>
                @else
                    <p class="flex items-center gap-2 font-bold text-slate-900"><x-ui-icon name="shield-check" class="h-5 w-5 text-blue-600" /> Recibimos tu pregunta</p>
                    <p class="mt-1 text-sm text-slate-600">La estamos revisando para enviarla a los especialistas. Te avisaremos por correo cuando tenga respuesta. Guarda este enlace si quieres volver a verla.</p>
                @endif
            </div>

            @if (count($answers) > 0)
                <div class="mt-6 space-y-4">
                    @foreach ($answers as $answer)
                        @include('questions._answer', ['answer' => $answer])
                    @endforeach
                </div>
                <p class="mt-4 text-xs text-slate-500">Esta información es orientativa y no reemplaza una consulta médica. Si empeoras o tienes una urgencia, acude a un servicio de urgencias.</p>
            @endif
        </div>
    </main>
</x-guest-layout>
