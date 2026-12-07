{{-- actividad-admin: citas, dinero y cuenta de cada médico y clínica. Recibe $tab, $section, $filters, $statuses, $rows (paginador) y $totals --}}
@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('administrator.dashboard')],
    ['name' => 'Actividad de médicos y clínicas'],
];
$isDoctors = $tab === 'doctors';
$tz = \App\Support\Tz::business();
$sections = ['appointments' => 'Citas', 'money' => 'Dinero', 'account' => 'Cuenta'];
$clean = fn (array $a) => array_filter($a, fn ($v) => $v !== null && $v !== '');
$params = fn (array $extra = []) => $clean(array_merge(['tab' => $tab, 'section' => $section, 'q' => $filters['q'], 'from' => $filters['from'], 'to' => $filters['to'], 'sort' => $filters['sort'], 'dir' => $filters['dir']], $extra));
$sortUrl = fn (string $key) => route('administrator.activity.index', $params([
    'sort' => $key,
    'dir'  => ($filters['sort'] === $key && $filters['dir'] === 'asc') ? 'desc' : 'asc',
    'page' => null,
]));
$arrow = fn (string $key) => $filters['sort'] === $key ? ($filters['dir'] === 'asc' ? ' ↑' : ' ↓') : '';
$tabUrl = fn (string $t) => route('administrator.activity.index', $clean(['tab' => $t, 'section' => $section, 'q' => $filters['q'], 'from' => $filters['from'], 'to' => $filters['to']]));
$sectionUrl = fn (string $s) => route('administrator.activity.index', $clean(['tab' => $tab, 'section' => $s, 'q' => $filters['q'], 'from' => $filters['from'], 'to' => $filters['to']]));
$plural = fn (int $n, string $one, string $many) => $n . ' ' . ($n === 1 ? $one : $many);
$money = fn ($v) => (($v ?? 0) < 0 ? '-$' : '$') . number_format(abs((float) $v), 0, ',', '.');
$usd = fn ($v) => 'US$ ' . number_format((float) $v, (float) $v < 1 ? 3 : 2, '.', ',');
$date = fn ($d) => $d ? $d->copy()->timezone($tz)->format('d/m/Y') : '—';
$colspan = match ($section) { 'money' => 6, 'account' => 6, default => 1 + count($statuses) + 5 };
$th = 'p-3 whitespace-nowrap';
$sortTh = fn (string $key, string $label, string $class = '', string $title = '') =>
    '<th class="' . $th . ' ' . $class . '"' . ($title !== '' ? ' title="' . e($title) . '"' : '') . '><a href="' . e($sortUrl($key)) . '" class="hover:text-indigo-700">' . e($label) . e($arrow($key)) . '</a></th>';
$card = 'bg-white rounded-xl border border-gray-200 p-4';
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="container mx-auto px-4 py-8">

        <div class="mb-6">
            <h2 class="text-2xl font-bold text-gray-800">Actividad de médicos y clínicas</h2>
            <p class="text-sm text-gray-500 mt-1">Citas, dinero y estado de la cuenta de cada médico y clínica.</p>
        </div>

        <div class="flex flex-wrap gap-2 mb-3">
            <a href="{{ $tabUrl('doctors') }}" class="px-4 py-2 rounded-lg text-sm font-semibold {{ $isDoctors ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-300 hover:bg-gray-50' }}">Médicos</a>
            <a href="{{ $tabUrl('clinics') }}" class="px-4 py-2 rounded-lg text-sm font-semibold {{ !$isDoctors ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-gray-600 border border-gray-300 hover:bg-gray-50' }}">Clínicas</a>
        </div>
        <div class="flex flex-wrap gap-1 mb-4 border-b border-gray-200">
            @foreach ($sections as $key => $label)
                <a href="{{ $sectionUrl($key) }}" class="px-4 py-2 text-sm font-semibold -mb-px border-b-2 {{ $section === $key ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-gray-500 hover:text-gray-800' }}">{{ $label }}</a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('administrator.activity.index') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 mb-6">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="hidden" name="section" value="{{ $section }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Buscar</label>
                    <input type="text" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="{{ $isDoctors ? 'Nombre o correo del médico' : 'Nombre o correo de la clínica' }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Citas desde</label>
                    <input type="date" name="from" value="{{ $filters['from'] }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Citas hasta</label>
                    <input type="date" name="to" value="{{ $filters['to'] }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-700">Filtrar</button>
                    <a href="{{ route('administrator.activity.index', ['tab' => $tab, 'section' => $section]) }}" class="px-4 py-2 rounded-lg text-sm font-medium text-gray-600 border border-gray-300 hover:bg-gray-50">Limpiar</a>
                </div>
            </div>
        </form>

        {{-- Tarjetas de la vista --}}
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3 mb-4">
            <div class="{{ $card }}">
                <p class="text-[11px] font-bold text-gray-500 uppercase">{{ $isDoctors ? 'Médicos' : 'Clínicas' }}</p>
                <p class="text-xl font-black text-gray-800">{{ number_format($totals['owners'], 0, ',', '.') }}</p>
            </div>
            @if ($section === 'appointments')
                <div class="{{ $card }}">
                    <p class="text-[11px] font-bold text-gray-500 uppercase">Citas</p>
                    <p class="text-xl font-black text-gray-800">{{ number_format($totals['total'], 0, ',', '.') }}</p>
                </div>
                <div class="{{ $card }}">
                    <p class="text-[11px] font-bold text-gray-500 uppercase">Virtuales · Presenciales</p>
                    <p class="text-xl font-black text-gray-800">{{ number_format($totals['virtual'], 0, ',', '.') }} · {{ number_format($totals['presential'], 0, ',', '.') }}</p>
                </div>
                <div class="{{ $card }}">
                    <p class="text-[11px] font-bold text-gray-500 uppercase">Canceladas</p>
                    <p class="text-xl font-black text-gray-800">{{ number_format($totals['cancelled'] ?? 0, 0, ',', '.') }}</p>
                </div>
                <div class="{{ $card }}">
                    <p class="text-[11px] font-bold text-gray-500 uppercase">Reagendadas</p>
                    <p class="text-xl font-black text-gray-800">{{ number_format($totals['rescheduled'], 0, ',', '.') }}</p>
                </div>
            @elseif ($section === 'money')
                <div class="{{ $card }}">
                    <p class="text-[11px] font-bold text-gray-500 uppercase">Ganado por {{ $isDoctors ? 'médicos' : 'clínicas' }}</p>
                    <p class="text-xl font-black text-gray-800">{{ $money($totals['earned']) }}</p>
                </div>
                <div class="{{ $card }}">
                    <p class="text-[11px] font-bold text-gray-500 uppercase">Ya pagado</p>
                    <p class="text-xl font-black text-emerald-700">{{ $money($totals['paid']) }}</p>
                </div>
                <div class="{{ $card }}">
                    <p class="text-[11px] font-bold text-gray-500 uppercase">Por pagar</p>
                    <p class="text-xl font-black text-amber-700">{{ $money($totals['pending']) }}</p>
                </div>
                <div class="{{ $card }} col-span-2 lg:col-span-2">
                    <p class="text-[11px] font-bold text-gray-500 uppercase">Comisión neta de OpenDoctor</p>
                    <p class="text-xl font-black {{ $totals['commission'] < 0 ? 'text-red-700' : 'text-gray-800' }}">{{ $money($totals['commission']) }}</p>
                </div>
            @else
                <div class="{{ $card }}">
                    <p class="text-[11px] font-bold text-gray-500 uppercase">Planes de pago</p>
                    <p class="text-xl font-black text-gray-800">{{ number_format($totals['paid_plans'], 0, ',', '.') }}</p>
                </div>
                @if ($isDoctors)
                    <div class="{{ $card }}">
                        <p class="text-[11px] font-bold text-gray-500 uppercase">Publicaciones</p>
                        <p class="text-xl font-black text-gray-800">{{ number_format($totals['publications'], 0, ',', '.') }}</p>
                    </div>
                @endif
                <div class="{{ $card }}">
                    <p class="text-[11px] font-bold text-gray-500 uppercase">Galería</p>
                    <p class="text-sm font-black text-gray-800 pt-1">{{ $plural($totals['photos'], 'foto', 'fotos') }} · {{ $plural($totals['videos'], 'video', 'videos') }}</p>
                </div>
                <div class="{{ $card }} col-span-2">
                    <p class="text-[11px] font-bold text-gray-500 uppercase">Escriba con IA</p>
                    <p class="text-sm font-black text-gray-800 pt-1">{{ $plural($totals['scribe_runs'], 'uso', 'usos') }} · {{ number_format($totals['scribe_minutes'], 1, ',', '.') }} min · {{ $usd($totals['scribe_usd']) }}</p>
                </div>
            @endif
        </div>

        @if ($section === 'money' && ($totals['other_currency'] ?? 0) > 0)
            <div class="mb-4 p-3 text-sm text-amber-800 rounded-xl bg-amber-50 border border-amber-200">
                Hay {{ $totals['other_currency'] }} {{ $totals['other_currency'] === 1 ? 'liquidación' : 'liquidaciones' }} en otra moneda que no se suman aquí (solo COP).
            </div>
        @endif

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-100 border-b border-gray-200 text-gray-600 text-xs font-semibold uppercase tracking-wider">
                            {!! $sortTh('name', $isDoctors ? 'Médico' : 'Clínica') !!}
                            @if ($section === 'appointments')
                                @foreach ($statuses as $key => $label)
                                    {!! $sortTh($key, $label, 'text-center') !!}
                                @endforeach
                                {!! $sortTh('rescheduled', 'Reagendadas', 'text-center', 'Veces que se reagendó una cita (paciente, médico, clínica o administrador)') !!}
                                {!! $sortTh('total', 'Total', 'text-center') !!}
                                {!! $sortTh('virtual', 'Virtuales', 'text-center') !!}
                                {!! $sortTh('presential', 'Presenciales', 'text-center', 'Presenciales (todas). Debajo: de las confirmadas o completadas, cuántas se pagaron en línea y cuántas no') !!}
                            @elseif ($section === 'money')
                                {!! $sortTh('earned', 'Ganado', '', 'Lo que le corresponde por sus citas pagadas en línea (precio completo de la cita). Debajo, cuánto ya se le pagó y cuánto está pendiente') !!}
                                {!! $sortTh('commission', 'Comisión neta nuestra', '', 'Comisión de la plataforma menos el costo de la pasarela, descontando promociones. Es negativa cuando las promociones superan lo cobrado (misma cuenta del Dashboard)') !!}
                                {!! $sortTh('pending', 'Por pagar', '') !!}
                                {!! $sortTh('last_charge', 'Último cobro a un paciente', '', 'Último pago en línea aprobado de uno de sus pacientes (los códigos del 100 % no son un cobro)') !!}
                                {!! $sortTh('last_payout', 'Última liquidación pagada', '', 'Cuándo se le transfirió dinero por última vez') !!}
                            @else
                                {!! $sortTh('plan', 'Plan', '', 'Plan actual de la cuenta. Debajo, cuándo vence el último pago') !!}
                                @if ($isDoctors)
                                    {!! $sortTh('publications', 'Publicaciones') !!}
                                @else
                                    {!! $sortTh('doctors', 'Médicos', 'text-center', 'Médicos vinculados y aprobados') !!}
                                @endif
                                {!! $sortTh('photos', 'Galería') !!}
                                {!! $sortTh('scribe_usd', 'Escriba con IA', '', 'Usos, minutos de audio y costo estimado en USD (tarifas de ai_rates)') !!}
                                {!! $sortTh('updated', 'Perfil actualizado', '', 'Última modificación del perfil') !!}
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        @forelse ($rows as $r)
                            <tr class="hover:bg-gray-50 transition align-top">
                                <td class="p-3">
                                    <span class="font-bold text-gray-800">{{ $r['name'] }}</span>
                                    @if (!$r['active'])
                                        <span class="ml-1 px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-red-100 text-red-700">Inactivo</span>
                                    @endif
                                    <span class="block text-xs text-gray-400">{{ $r['email'] }}</span>
                                </td>

                                @if ($section === 'appointments')
                                    @foreach ($statuses as $key => $label)
                                        @php $n = $r['appointments'][$key] ?? 0; @endphp
                                        <td class="p-3 text-center {{ $n ? 'font-semibold text-gray-800' : 'text-gray-300' }}">{{ $n }}</td>
                                    @endforeach
                                    <td class="p-3 text-center {{ $r['rescheduled'] ? 'font-semibold text-gray-800' : 'text-gray-300' }}">{{ $r['rescheduled'] }}</td>
                                    <td class="p-3 text-center font-bold text-gray-800">
                                        {{ $r['appointments']['total'] }}
                                        @if ($isDoctors && $r['in_clinic'])
                                            <span class="block text-[11px] font-normal text-gray-400">{{ $r['in_clinic'] }} en clínica</span>
                                        @endif
                                    </td>
                                    @php $m = $r['modality']; @endphp
                                    <td class="p-3 text-center {{ $m['virtual'] ? 'font-semibold text-gray-800' : 'text-gray-300' }}">{{ $m['virtual'] }}</td>
                                    <td class="p-3 text-center {{ $m['presential'] ? 'font-semibold text-gray-800' : 'text-gray-300' }}">
                                        {{ $m['presential'] }}
                                        @if ($m['presential_online'] || $m['presential_other'])
                                            <span class="block text-[11px] font-normal text-gray-400 whitespace-nowrap">{{ $m['presential_online'] }} en línea · {{ $m['presential_other'] }} sin pago en línea</span>
                                        @endif
                                    </td>

                                @elseif ($section === 'money')
                                    @php $d = $r['money']; @endphp
                                    <td class="p-3 whitespace-nowrap">
                                        <span class="font-bold {{ $d['earned'] ? 'text-gray-800' : 'text-gray-300' }}">{{ $money($d['earned']) }}</span>
                                        @if ($d['earned'])
                                            <span class="block text-[11px] text-gray-400">{{ $money($d['paid']) }} pagado</span>
                                        @endif
                                    </td>
                                    <td class="p-3 whitespace-nowrap font-semibold {{ $d['commission'] < 0 ? 'text-red-700' : ($d['commission'] > 0 ? 'text-gray-800' : 'text-gray-300') }}">{{ $money($d['commission']) }}</td>
                                    <td class="p-3 whitespace-nowrap {{ $d['pending'] ? 'font-semibold text-amber-700' : 'text-gray-300' }}">{{ $money($d['pending']) }}</td>
                                    <td class="p-3 whitespace-nowrap text-gray-600">{{ $date($d['last_charge']) }}</td>
                                    <td class="p-3 whitespace-nowrap text-gray-600">{{ $date($d['last_payout']) }}</td>

                                @else
                                    @php
                                        $pl = $r['plan'];
                                        $p = $r['publications'];
                                        $pubParts = array_filter([
                                            $p['approved'] ? $plural($p['approved'], 'publicada', 'publicadas') : null,
                                            $p['pending'] ? $p['pending'] . ' en revisión' : null,
                                            $p['rejected'] ? $plural($p['rejected'], 'rechazada', 'rechazadas') : null,
                                            $p['hidden'] ? $plural($p['hidden'], 'oculta', 'ocultas') : null,
                                        ]);
                                        $sc = $r['scribe'];
                                        $exp = $pl['expires_at'];
                                        $left = $exp ? (int) now()->diffInDays($exp, false) : null;
                                    @endphp
                                    <td class="p-3">
                                        <span class="font-semibold text-gray-800">{{ $pl['name'] ?? 'Sin plan' }}</span>
                                        @if ($pl['price'] <= 0)
                                            <span class="block text-[11px] text-gray-400">Gratis</span>
                                        @elseif ($exp === null)
                                            <span class="block text-[11px] text-amber-600">Sin pago registrado</span>
                                        @elseif ($left < 0)
                                            <span class="block text-[11px] text-red-600">Venció el {{ $date($exp) }}</span>
                                        @else
                                            <span class="block text-[11px] {{ $left <= 7 ? 'text-amber-600' : 'text-gray-400' }}">Vence el {{ $date($exp) }}</span>
                                        @endif
                                    </td>
                                    @if ($isDoctors)
                                        <td class="p-3">
                                            @if ($p['total'])
                                                <span class="font-bold text-gray-800">{{ $p['total'] }}</span>
                                                <span class="block text-[11px] text-gray-400">{{ implode(' · ', $pubParts) }}</span>
                                            @else
                                                <span class="text-gray-300">0</span>
                                            @endif
                                        </td>
                                    @else
                                        <td class="p-3 text-center {{ $r['doctors'] ? 'font-semibold text-gray-800' : 'text-gray-300' }}">{{ $r['doctors'] }}</td>
                                    @endif
                                    <td class="p-3 whitespace-nowrap {{ ($r['photos'] || $r['videos']) ? 'text-gray-700' : 'text-gray-300' }}">
                                        {{ $plural($r['photos'], 'foto', 'fotos') }} · {{ $plural($r['videos'], 'video', 'videos') }}
                                    </td>
                                    <td class="p-3 whitespace-nowrap">
                                        @if ($sc['runs'])
                                            <span class="font-bold text-gray-800">{{ $plural($sc['runs'], 'uso', 'usos') }}</span>
                                            <span class="block text-[11px] text-gray-400">{{ number_format($sc['minutes'], 1, ',', '.') }} min · {{ $usd($sc['usd']) }}</span>
                                        @else
                                            <span class="text-gray-300">0</span>
                                        @endif
                                    </td>
                                    <td class="p-3 whitespace-nowrap text-gray-600">{{ $date($r['updated_at']) }}</td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $colspan }}" class="p-8 text-center text-gray-500">No hay {{ $isDoctors ? 'médicos' : 'clínicas' }} con estos filtros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">{{ $rows->links() }}</div>

        <p class="mt-4 text-xs text-gray-400 leading-relaxed">
            El rango de fechas filtra por la fecha de la cita.
            @if ($section === 'appointments')
                Las citas se cuentan por su estado actual. Las presenciales muestran, de las confirmadas o completadas, cuántas se pagaron en línea y cuántas no: «sin pago en línea» no significa que no se pagó, pues pudo pagarse en la sede.
                «Reagendadas» son las veces que se cambió la fecha de una cita, la haya movido el paciente, el médico, la clínica o el administrador.
            @elseif ($section === 'money')
                Solo cuenta lo pagado en línea (lo que se paga en la sede no pasa por OpenDoctor). «Ganado» es lo que le corresponde al médico o a la clínica, ya pagado o por pagar; si la cita fue de una clínica, el dinero va a la clínica y no al médico que atendió.
                «Comisión neta» es la comisión menos el costo de la pasarela, descontando promociones: la misma cuenta del Dashboard. Un reembolso retira la liquidación pendiente, así que no suma.
                «Último cobro» y «Última liquidación» son siempre las más recientes, sin importar el rango de fechas.
            @else
                Plan y vencimiento: «Vence» es el fin del último pago de suscripción aprobado; los planes gratis no vencen.
                La galería cuenta solo los archivos activos del perfil (no los de las publicaciones). El escriba muestra los usos registrados desde que se instaló el registro; en las clínicas, los de su cuenta.
                «Perfil actualizado» es la última modificación del registro: también cambia con procesos automáticos, como la verificación en ReTHUS.
            @endif
        </p>
    </div>
</x-admin-layout>
