@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
    ['name' => 'Preguntas de pacientes'],
];
$fmt = fn ($d) => $d ? $d->timezone('America/Bogota')->locale('es')->translatedFormat('j M Y') : '—';
$tabs = ['pending' => 'Por responder', 'mine' => 'Mis respuestas'];
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="mx-auto max-w-5xl px-4 py-8">
        <div class="mb-6">
            <h2 class="flex items-center gap-2 text-2xl font-black text-slate-800"><x-ui-icon name="chat" class="h-6 w-6 text-blue-600" /> Preguntas de pacientes</h2>
            <p class="text-sm text-slate-500">Pacientes que preguntan por tus especialidades. Tu respuesta aparece con tu foto y tu perfil, y quien la lea puede reservar contigo.</p>
        </div>

        @if (session('success'))<div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</div>@endif

        @if (! $enabled)
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">Esta sección aún no está activa. Te avisaremos cuando lleguen las primeras preguntas.</div>
        @else
            @if (! $visible)
                <div class="mb-4 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    <x-ui-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                    <p>Tu cuenta aún no está visible al público (activa y aprobada). Cuando lo esté podrás responder preguntas.</p>
                </div>
            @endif

            <div class="mb-5 flex gap-2 border-b border-slate-200">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('partner.questions.index', ['tab' => $key]) }}" class="-mb-px border-b-2 px-4 py-2 text-sm font-semibold {{ $tab === $key ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                        {{ $label }} @if ($key === 'pending' && $pending > 0)<span class="ml-1 rounded-full bg-blue-600 px-2 py-0.5 text-xs text-white">{{ $pending }}</span>@endif
                    </a>
                @endforeach
            </div>

            @if ($tab === 'pending')
                @forelse ($inbox as $q)
                    <a href="{{ route('partner.questions.show', $q) }}" class="mb-3 block rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-blue-300">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                            <span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-bold text-blue-700">{{ $q->specialty?->name }}</span>
                            <span>{{ $fmt($q->moderated_at ?? $q->filtered_at ?? $q->verified_at) }}</span>
                            <span>· {{ $q->published_answers_count }} {{ $q->published_answers_count === 1 ? 'respuesta' : 'respuestas' }}</span>
                            @if ($q->urgency === 'Alta')<span class="rounded-full bg-red-50 px-2.5 py-0.5 font-bold text-red-700">Posible urgencia</span>@endif
                        </div>
                        <p class="mt-2 line-clamp-3 whitespace-pre-line text-sm text-slate-700">{{ $q->body }}</p>
                    </a>
                @empty
                    <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-slate-400">
                        <p class="text-sm font-medium">No hay preguntas por responder</p>
                        <p class="mt-1 text-xs">Cuando un paciente pregunte por tus especialidades, te llegará un aviso en la campana.</p>
                    </div>
                @endforelse
                <div class="mt-4">{{ $inbox->links() }}</div>
            @else
                @forelse ($mine as $a)
                    <a href="{{ route('partner.questions.show', $a->question_id) }}" class="mb-3 block rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-blue-300">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                            <span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-bold text-blue-700">{{ $a->question?->specialty?->name }}</span>
                            <span>Respondida el {{ $fmt($a->published_at) }}</span>
                            @if ($a->status === 'hidden')<span class="rounded-full bg-amber-50 px-2.5 py-0.5 font-bold text-amber-800">Oculta por el equipo</span>@endif
                        </div>
                        <p class="mt-2 line-clamp-2 whitespace-pre-line text-sm text-slate-700">{{ $a->body }}</p>
                    </a>
                @empty
                    <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-400">Aún no has respondido preguntas.</div>
                @endforelse
                <div class="mt-4">{{ $mine->links() }}</div>
            @endif
        @endif
    </div>
</x-admin-layout>
