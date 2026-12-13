@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('administrator.dashboard')],
    ['name' => 'Preguntas y respuestas', 'href' => route('administrator.questions.index')],
    ['name' => 'Revisión de preguntas'],
];

$inputBase = 'w-full px-4 py-2 bg-slate-900 border border-white/10 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500';
$tabs = ['review' => 'Por revisar', 'approved' => 'Aprobadas', 'rejected' => 'Rechazadas', 'all' => 'Todas'];
$statusBadge = [
    'pending_review' => ['Esperando a la IA', 'bg-slate-500/20 text-slate-300'],
    'needs_review'   => ['Por revisar', 'bg-amber-500/20 text-amber-300'],
    'approved'       => ['Aprobada', 'bg-emerald-500/20 text-emerald-300'],
    'rejected'       => ['Rechazada', 'bg-red-500/20 text-red-300'],
    'expired'        => ['Vencida sin respuesta', 'bg-slate-500/20 text-slate-300'],
];
$fmt = fn ($d) => $d ? $d->timezone('America/Bogota')->locale('es')->translatedFormat('j M Y, g:i a') : '—';
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="space-y-6">

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-2">
                <h1 class="flex items-center gap-3 text-3xl font-black"><x-ui-icon name="chat" class="h-8 w-8 text-blue-500" /> Revisión de preguntas</h1>
                <p class="text-slate-400">
                    @if ($autoMode)
                        Modo automático: la IA aprueba y rechaza lo claro; aquí llega lo dudoso.
                    @else
                        Modo manual: la IA solo sugiere y todas las preguntas llegan aquí para que tú decidas.
                    @endif
                </p>
            </div>
            <a href="{{ route('administrator.questions.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-white/10 bg-slate-800 px-4 py-2 text-sm font-semibold text-slate-200 transition hover:bg-slate-700">
                <x-ui-icon name="cog" class="h-4 w-4" /> Ajustes
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-4 font-semibold text-emerald-400">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-lg border border-red-500/30 bg-red-500/10 p-4 font-semibold text-red-400">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-300">{{ $errors->first() }}</div>
        @endif

        <nav class="flex flex-wrap gap-2" aria-label="Filtros">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('administrator.questions.queue', ['f' => $key]) }}"
                   class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $filter === $key ? 'bg-blue-600 text-white' : 'border border-white/10 bg-slate-800 text-slate-300 hover:bg-slate-700' }}">
                    {{ $label }}@if (isset($counts[$key])) <span class="ml-1 opacity-80">({{ $counts[$key] }})</span>@endif
                </a>
            @endforeach
        </nav>

        @forelse ($questions as $q)
            @php
                [$badgeText, $badgeClass] = $statusBadge[$q->status] ?? [$q->status, 'bg-slate-500/20 text-slate-300'];
                $reasons = collect($q->ai_reasons ?? []);
                $note = $reasons->first(fn ($r) => str_starts_with((string) $r, 'note:'));
                $codes = $reasons->reject(fn ($r) => str_starts_with((string) $r, 'note:'));
                $canApprove = in_array($q->status, ['needs_review', 'pending_review', 'rejected'], true);
                $canReject = in_array($q->status, ['needs_review', 'pending_review', 'approved'], true);
            @endphp
            <article class="space-y-4 rounded-xl border {{ $q->urgency === 'Alta' ? 'border-red-500/40' : 'border-white/10' }} bg-slate-800 p-6">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="rounded-full px-2.5 py-0.5 font-bold {{ $badgeClass }}">{{ $badgeText }}</span>
                    @if ($q->urgency === 'Alta')<span class="rounded-full bg-red-500/20 px-2.5 py-0.5 font-bold text-red-300">Posible urgencia</span>@endif
                    <span class="rounded-full bg-blue-500/20 px-2.5 py-0.5 font-bold text-blue-300">{{ $q->specialty?->name ?? '—' }}</span>
                    @if ($q->ai_verdict)<span class="text-slate-400">IA sugiere: <strong>{{ ['approve' => 'aprobar', 'review' => 'revisar', 'reject' => 'rechazar'][$q->ai_verdict] ?? $q->ai_verdict }}</strong></span>@endif
                    <span class="ml-auto text-slate-500">Confirmada {{ $fmt($q->verified_at) }}</span>
                </div>

                <p class="whitespace-pre-line rounded-lg bg-slate-900 p-4 text-sm leading-6 text-slate-200">{{ $q->body }}</p>

                @if ($codes->isNotEmpty() || $note)
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @foreach ($codes as $code)
                            <span class="rounded-full border border-white/10 px-2.5 py-0.5 text-slate-300">{{ $labels[$code] ?? $code }}</span>
                        @endforeach
                        @if ($note)<span class="text-slate-400">«{{ \Illuminate\Support\Str::after($note, 'note:') }}»</span>@endif
                    </div>
                @endif

                @if ($q->status === 'rejected' && $q->reject_reason)
                    <p class="text-sm text-red-300">Motivo enviado: {{ $q->reject_reason }}</p>
                @endif

                <div class="grid gap-4 lg:grid-cols-2">
                    @if ($canApprove)
                        <details class="rounded-lg border border-white/10 bg-slate-900/50 p-4">
                            <summary class="cursor-pointer text-sm font-semibold text-emerald-300">Aprobar{{ $q->status === 'rejected' ? ' (era rechazada)' : '' }}</summary>
                            <form method="POST" action="{{ route('administrator.questions.approve', $q) }}" class="mt-3 space-y-3">
                                @csrf
                                <input type="hidden" name="f" value="{{ $filter }}">
                                <label class="block text-xs font-semibold text-slate-400" for="body-{{ $q->id }}">Texto que verán los médicos (corrígelo si trae datos personales)</label>
                                <textarea id="body-{{ $q->id }}" name="body" rows="4" maxlength="{{ $max }}" class="{{ $inputBase }}">{{ $q->body }}</textarea>
                                <label class="block text-xs font-semibold text-slate-400" for="sp-{{ $q->id }}">Especialidad</label>
                                <select id="sp-{{ $q->id }}" name="specialty_id" class="{{ $inputBase }}">
                                    @if (!collect($specialties)->contains('id', $q->specialty_id))<option value="{{ $q->specialty_id }}" selected>{{ $q->specialty?->name }} (sin médicos visibles)</option>@endif
                                    @foreach ($specialties as $s)<option value="{{ $s['id'] }}" @selected($s['id'] === (int) $q->specialty_id)>{{ $s['name'] }}</option>@endforeach
                                </select>
                                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"><x-ui-icon name="check" class="h-4 w-4" /> Aprobar</button>
                            </form>
                        </details>
                    @endif

                    @if ($q->status === 'approved')
                        <details class="rounded-lg border border-white/10 bg-slate-900/50 p-4">
                            <summary class="cursor-pointer text-sm font-semibold text-blue-300">Cambiar especialidad</summary>
                            <form method="POST" action="{{ route('administrator.questions.reassign', $q) }}" class="mt-3 space-y-3">
                                @csrf
                                <input type="hidden" name="f" value="{{ $filter }}">
                                <p class="text-xs text-slate-400">Se avisa a los médicos de la nueva especialidad. Las respuestas ya publicadas se conservan.</p>
                                <label class="block text-xs font-semibold text-slate-400" for="re-{{ $q->id }}">Nueva especialidad</label>
                                <select id="re-{{ $q->id }}" name="specialty_id" class="{{ $inputBase }}">
                                    @foreach ($specialties as $s)@if ($s['id'] !== (int) $q->specialty_id)<option value="{{ $s['id'] }}">{{ $s['name'] }}</option>@endif @endforeach
                                </select>
                                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"><x-ui-icon name="arrow-right" class="h-4 w-4" /> Reasignar</button>
                            </form>
                        </details>
                    @endif

                    @if ($canReject)
                        <details class="rounded-lg border border-white/10 bg-slate-900/50 p-4">
                            <summary class="cursor-pointer text-sm font-semibold text-red-300">Rechazar</summary>
                            <form method="POST" action="{{ route('administrator.questions.reject', $q) }}" class="mt-3 space-y-3">
                                @csrf
                                <input type="hidden" name="f" value="{{ $filter }}">
                                <label class="block text-xs font-semibold text-slate-400" for="why-{{ $q->id }}">Motivo (le llega por correo a quien preguntó; no repitas su pregunta)</label>
                                <textarea id="why-{{ $q->id }}" name="reason" rows="3" maxlength="500" required class="{{ $inputBase }}" placeholder="Ej.: Tu mensaje no parecía una consulta de salud."></textarea>
                                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-red-700"><x-ui-icon name="trash" class="h-4 w-4" /> Rechazar y avisar</button>
                            </form>
                        </details>
                    @endif

                    @if ($q->status === 'rejected')
                        <form method="POST" action="{{ route('administrator.questions.reopen', $q) }}">
                            @csrf
                            <input type="hidden" name="f" value="{{ $filter }}">
                            <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-white/10 bg-slate-800 px-4 py-2 text-sm font-semibold text-slate-200 transition hover:bg-slate-700">Devolver a la cola</button>
                        </form>
                    @endif
                </div>

                @if ($q->answers->isNotEmpty())
                    <div class="space-y-3 border-t border-white/10 pt-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Respuestas de médicos ({{ $q->answers->count() }})</p>
                        @foreach ($q->answers as $ans)
                            <div class="rounded-lg border border-white/10 bg-slate-900/50 p-4 {{ $ans->status === 'hidden' ? 'opacity-60' : '' }}">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
                                    <span class="font-semibold text-slate-200">{{ $ans->doctor_name }} @if ($ans->doctor_specialty)· {{ $ans->doctor_specialty }}@endif</span>
                                    <span>{{ $fmt($ans->published_at) }} @if ($ans->status === 'hidden')· <span class="font-bold text-amber-300">Oculta</span>@endif</span>
                                </div>
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-200">{{ $ans->body }}</p>
                                <form method="POST" action="{{ route($ans->status === 'hidden' ? 'administrator.questions.answers.unhide' : 'administrator.questions.answers.hide', $ans) }}" class="mt-3">
                                    @csrf
                                    <input type="hidden" name="f" value="{{ $filter }}">
                                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-white/10 bg-slate-800 px-4 py-1.5 text-xs font-semibold text-slate-200 transition hover:bg-slate-700">{{ $ans->status === 'hidden' ? 'Mostrar' : 'Ocultar respuesta' }}</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-xl border border-white/10 bg-slate-800 p-8 text-center text-slate-400">No hay preguntas en esta lista.</div>
        @endforelse

        <div>{{ $questions->links() }}</div>
    </div>
</x-admin-layout>
