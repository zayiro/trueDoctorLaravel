@php
$breadcrumbs = [
    ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
    ['name' => 'Mi informe con IA'],
];
$fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->timezone('America/Bogota')->isoFormat('D MMM YYYY · h:mm a') : '—';
$state = $report['state'];
$box = 'background:#ffffff;border:1px solid #e2e8f0;border-radius:1rem;padding:20px;';
$btn = 'border:0;border-radius:.5rem;padding:.5rem 1rem;font-size:.875rem;font-weight:700;cursor:pointer;';
@endphp

<x-admin-layout :breadcrumbs="$breadcrumbs">
    <div class="py-8 px-4 space-y-6">

        <div>
            <h1 class="text-2xl font-bold text-gray-900">Mi informe de salud con IA</h1>
            <p class="text-sm text-gray-500">Un resumen ordenado de la información de tu perfil y de tus consultas, preparado con inteligencia artificial.</p>
        </div>

        @if (session('success'))
            <div style="padding:.75rem 1rem;border:1px solid #6ee7b7;background:#ecfdf5;color:#065f46;border-radius:.75rem;font-size:.875rem;">{{ session('success') }}</div>
        @endif
        @if (session('error') || $errors->any())
            <div style="padding:.75rem 1rem;border:1px solid #fca5a5;background:#fef2f2;color:#991b1b;border-radius:.75rem;font-size:.875rem;">{{ session('error') ?: $errors->first() }}</div>
        @endif

        @if ($state === 'not_eligible')
            <div style="{{ $box }}">
                <p style="margin:0;font-size:14px;color:#334155;">Tu perfil de salud está al <strong>{{ $report['percent'] }}%</strong>. Con <strong>{{ $report['threshold'] }}%</strong> habilitas tu informe con IA.</p>
                <p style="margin:12px 0 0;"><a href="{{ route('admin.dashboard') }}" style="font-size:13px;font-weight:800;color:#ffffff;background:#4f46e5;border-radius:10px;padding:8px 14px;text-decoration:none;">Completar mi perfil</a></p>
            </div>
        @elseif ($state === 'not_accepted')
            <div style="{{ $box }}">
                {{-- REVISAR CON ABOGADO (Ley 1581 de 2012, datos sensibles de salud): texto del aviso y alcance. Al cambiarlo, sube PatientReportConsent::TEXT_VERSION. --}}
                <h2 style="margin:0 0 8px;font-size:16px;font-weight:800;color:#1e293b;">Antes de generar tu informe</h2>
                <ul style="margin:0;padding-left:18px;font-size:13px;line-height:1.65;color:#334155;">
                    <li>Usamos inteligencia artificial para resumir tus <strong>alergias, medicamentos activos, cirugías, antecedentes familiares, condiciones permanentes, medidas y las consultas firmadas por tus médicos</strong>.</li>
                    <li>Para hacerlo, esa información se procesa con <strong>proveedores de IA externos</strong> (como OpenAI o Anthropic). No incluimos tu nombre, correo, teléfono ni identificación en lo que enviamos.</li>
                    <li>El informe <strong>no es un diagnóstico</strong>: es un resumen automático que puede tener errores. Tu médico siempre confirma contigo.</li>
                    <li>Se actualiza cuando tu información cambia, con un mínimo de días entre un informe y otro.</li>
                    <li>Es voluntario. Puedes retirar tu autorización cuando quieras: dejamos de generarlo y <strong>borramos los informes guardados</strong>.</li>
                </ul>
                <form method="POST" action="{{ route('patient.ai-report.accept') }}" style="margin:16px 0 0;display:grid;gap:10px;">
                    @csrf
                    <label style="display:flex;gap:8px;align-items:flex-start;font-size:13px;color:#1e293b;">
                        <input type="checkbox" name="accept" value="1" required style="margin-top:3px;">
                        <span>Entiendo y autorizo que se genere mi informe de salud con inteligencia artificial en los términos de este aviso.</span>
                    </label>
                    <label style="display:flex;gap:8px;align-items:flex-start;font-size:13px;color:#1e293b;">
                        <input type="checkbox" name="share" value="1" checked style="margin-top:3px;">
                        <span>Compartir mi informe <strong>solo con los médicos con los que tengo una cita</strong>, para que tengan un panorama de mi salud desde el primer minuto. Puedo apagarlo cuando quiera.</span>
                    </label>
                    <div><button type="submit" style="{{ $btn }}background:#1F6E63;color:#fff;">Generar mi informe</button></div>
                </form>
            </div>
        @else
            @if ($state === 'pending')
                <div style="{{ $box }}">
                    <p style="margin:0;font-size:14px;color:#334155;">Estamos preparando tu informe. Suele tardar uno o dos minutos; esta página se actualiza sola.</p>
                </div>
                <script>setTimeout(function () { location.reload(); }, 20000);</script>
            @elseif ($state === 'failed')
                <div style="{{ $box }}">
                    <p style="margin:0 0 12px;font-size:14px;color:#334155;">No pudimos preparar tu informe esta vez. Puedes intentarlo de nuevo.</p>
                    <form method="POST" action="{{ route('patient.ai-report.refresh') }}" style="margin:0;">
                        @csrf
                        <button type="submit" style="{{ $btn }}background:#4f46e5;color:#fff;">Intentar de nuevo</button>
                    </form>
                </div>
            @else
                <div style="{{ $box }}">
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;align-items:center;margin-bottom:12px;">
                        <span style="font-size:12px;color:#64748b;">Generado el {{ $fmt($report['generated_at']) }}{{ $report['updating'] ? ' · actualizándose…' : '' }}</span>
                        @if ($report['can_refresh'])
                            <form method="POST" action="{{ route('patient.ai-report.refresh') }}" style="margin:0;">
                                @csrf
                                <button type="submit" style="{{ $btn }}background:#eef2ff;color:#3730a3;">Actualizar ahora</button>
                            </form>
                        @endif
                    </div>
                    @include('shared.ai-report-content', ['data' => $report['data'], 'audience' => 'patient'])
                    <p style="margin:14px 0 0;font-size:11px;color:#64748b;">Resumen automático generado con inteligencia artificial a partir de tu información. No es un diagnóstico ni reemplaza la valoración de tu médico.</p>
                </div>
            @endif

            {{-- Compartir con los médicos --}}
            <div style="{{ $box }}">
                <h2 style="margin:0 0 6px;font-size:15px;font-weight:800;color:#1e293b;">¿Quién puede ver mi informe?</h2>
                @if ($report['sharing'])
                    <p style="margin:0 0 10px;font-size:13px;color:#334155;">Lo ven <strong>solo los médicos con los que tienes una cita</strong>. Cada vez que uno lo abre, queda registrado en «Quién vio mi historia».</p>
                    <form method="POST" action="{{ route('patient.ai-report.sharing') }}" style="margin:0;">
                        @csrf
                        <input type="hidden" name="share" value="0">
                        <button type="submit" style="{{ $btn }}background:#fff;color:#b91c1c;border:1px solid #fca5a5;">Dejar de compartir</button>
                    </form>
                @else
                    <p style="margin:0 0 10px;font-size:13px;color:#334155;">Ahora <strong>no se comparte</strong> con tus médicos: solo lo ves tú.</p>
                    <form method="POST" action="{{ route('patient.ai-report.sharing') }}" style="margin:0;">
                        @csrf
                        <input type="hidden" name="share" value="1">
                        <button type="submit" style="{{ $btn }}background:#1F6E63;color:#fff;">Compartir con mis médicos</button>
                    </form>
                @endif
            </div>

            {{-- Archivos de Registros Clínicos --}}
            @if ($files)
                <div style="{{ $box }}">
                    <h2 style="margin:0 0 6px;font-size:15px;font-weight:800;color:#1e293b;">Mis archivos de Registros Clínicos</h2>
                    @if (! $files['accepted'])
                        {{-- REVISAR CON ABOGADO (Ley 1581 de 2012, datos sensibles de salud): consentimiento APARTE del informe. Al cambiarlo, sube PatientReportConsent::TEXT_VERSION_FILES. --}}
                        <p style="margin:0 0 8px;font-size:13px;color:#334155;">Si quieres, la IA puede leer los exámenes y documentos que subiste a tus Registros Clínicos para que tu informe los tenga en cuenta. Es opcional y va aparte del informe.</p>
                        <ul style="margin:0;padding-left:18px;font-size:13px;line-height:1.65;color:#334155;">
                            <li>Solo se lee lo que <strong>tú marques</strong>, archivo por archivo. Ninguno está marcado al empezar.</li>
                            <li>Cada archivo marcado se envía <strong>completo</strong> (todas sus páginas, hasta el límite) a un <strong>proveedor de IA externo</strong> (como OpenAI o Anthropic). El archivo puede traer <strong>tu nombre, tu identificación u otros datos impresos</strong>, y el proveedor los recibe aunque nosotros no los guardemos.</li>
                            <li>Guardamos, cifrado, solo lo que la IA extrae (hallazgos, valores y conclusión), una sola vez por archivo. No copiamos el archivo a otro lugar.</li>
                            <li>La lectura <strong>puede tener errores y ningún médico la ha validado</strong>. Si compartes tu informe, tus médicos verán esos hallazgos marcados como «leídos por IA».</li>
                            <li>Puedes quitar un archivo, borrarlo o retirar este permiso cuando quieras: borramos lo que la IA leyó.</li>
                        </ul>
                        @if (count($files['files']) === 0)
                            <p style="margin:12px 0 0;font-size:13px;color:#64748b;">Aún no tienes archivos. Puedes subirlos en <a href="{{ url('/patient/history') }}" style="color:#4f46e5;font-weight:700;">Registros Clínicos</a>.</p>
                        @else
                            <form method="POST" action="{{ route('patient.ai-report.files.accept') }}" style="margin:14px 0 0;display:grid;gap:10px;">
                                @csrf
                                <label style="display:flex;gap:8px;align-items:flex-start;font-size:13px;color:#1e293b;">
                                    <input type="checkbox" name="accept_files" value="1" required style="margin-top:3px;">
                                    <span>Entiendo y autorizo que la IA lea los archivos que yo marque, en los términos de este aviso.</span>
                                </label>
                                <div><button type="submit" style="{{ $btn }}background:#1F6E63;color:#fff;">Permitir lectura de mis archivos</button></div>
                            </form>
                        @endif
                    @else
                        <p style="margin:0 0 10px;font-size:13px;color:#334155;">Marca los archivos que quieres incluir ({{ $files['included'] }} de {{ $files['max'] }}). La lectura tarda uno o dos minutos y después se actualiza tu informe.</p>
                        @if (count($files['files']) === 0)
                            <p style="margin:0 0 10px;font-size:13px;color:#64748b;">Aún no tienes archivos. Puedes subirlos en <a href="{{ url('/patient/history') }}" style="color:#4f46e5;font-weight:700;">Registros Clínicos</a>.</p>
                        @endif
                        @php $anyPending = false; @endphp
                        <div style="display:grid;gap:8px;">
                            @foreach ($files['files'] as $f)
                                @php
                                    if ($f['included'] && $f['status'] === 'pending') { $anyPending = true; }
                                    $label = ! $f['included'] ? null : match ($f['status']) {
                                        'done' => ['Incluido en tu informe', '#065f46'],
                                        'failed' => ['No pudimos leerlo', '#991b1b'],
                                        default => ['Leyendo…', '#92400e'],
                                    };
                                @endphp
                                <form method="POST" action="{{ route('patient.ai-report.files.toggle', $f['id']) }}" style="margin:0;display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;border:1px solid #e2e8f0;border-radius:12px;padding:8px 12px;">
                                    @csrf
                                    <span style="font-size:13px;color:#1e293b;"><strong>{{ $f['name'] }}</strong> <span style="color:#64748b;">· {{ $f['date'] }}</span>
                                        @if ($label)<span style="margin-left:6px;font-size:12px;font-weight:700;color:{{ $label[1] }};">{{ $label[0] }}</span>@endif
                                    </span>
                                    @if ($f['included'] && $f['status'] === 'failed')
                                        <span>
                                            <button type="submit" name="include" value="1" style="{{ $btn }}background:#eef2ff;color:#3730a3;">Reintentar</button>
                                            <button type="submit" name="include" value="0" style="{{ $btn }}background:#fff;color:#b91c1c;border:1px solid #fca5a5;">Quitar</button>
                                        </span>
                                    @elseif ($f['included'])
                                        <button type="submit" name="include" value="0" style="{{ $btn }}background:#fff;color:#b91c1c;border:1px solid #fca5a5;">Quitar</button>
                                    @else
                                        <button type="submit" name="include" value="1" style="{{ $btn }}background:#eef2ff;color:#3730a3;">Incluir en mi informe</button>
                                    @endif
                                </form>
                            @endforeach
                        </div>
                        @if ($anyPending)
                            <script>setTimeout(function () { location.reload(); }, 20000);</script>
                        @endif
                        <form method="POST" action="{{ route('patient.ai-report.files.withdraw') }}" style="margin:14px 0 0;" onsubmit="return confirm('¿Retirar el permiso y borrar lo que la IA leyó de tus archivos?');">
                            @csrf
                            <button type="submit" style="{{ $btn }}background:#fff;color:#b91c1c;border:1px solid #fca5a5;">Retirar el permiso de leer mis archivos</button>
                        </form>
                    @endif
                </div>
            @endif

            {{-- Retirar --}}
            <div style="{{ $box }}">
                <h2 style="margin:0 0 6px;font-size:15px;font-weight:800;color:#1e293b;">Retirar mi autorización</h2>
                <p style="margin:0 0 10px;font-size:13px;color:#334155;">Dejamos de generar tu informe, lo dejamos de compartir y <strong>borramos los informes guardados</strong> y lo que la IA leyó de tus archivos. Queda constancia de la fecha en «Mis consentimientos».</p>
                <form method="POST" action="{{ route('patient.ai-report.withdraw') }}" style="margin:0;" onsubmit="return confirm('¿Retirar tu autorización y borrar tus informes?');">
                    @csrf
                    <button type="submit" style="{{ $btn }}background:#fff;color:#b91c1c;border:1px solid #fca5a5;">Retirar y borrar mis informes</button>
                </form>
            </div>
        @endif
    </div>
</x-admin-layout>
