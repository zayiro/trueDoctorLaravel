<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1f2937; }
    h1 { font-size: 18px; margin: 0 0 3px; }
    h2 { font-size: 12px; background: #eef2ff; padding: 5px 8px; margin: 16px 0 6px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #d1d5db; padding: 4px 6px; text-align: left; vertical-align: top; }
    th { background: #f3f4f6; }
    .kv td:first-child { width: 32%; font-weight: bold; background: #f9fafb; }
    .muted { color: #6b7280; }
    .aviso { border: 1px solid #fcd34d; background: #fffbeb; padding: 6px 8px; margin-top: 10px; }
</style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p class="muted">{{ $subtitle }}</p>
    <p class="aviso">Este documento contiene información personal y sensible. Guárdalo en un lugar seguro y no lo compartas con quien no deba verlo.</p>

    @foreach ($sections as $s)
        <h2>{{ $s['title'] }}</h2>
        @if (($s['type'] ?? '') === 'note')
            <p class="muted">{{ $s['text'] }}</p>
        @elseif (($s['type'] ?? '') === 'kv')
            <table class="kv">
                @foreach ($s['rows'] as $label => $value)
                    <tr><td>{{ $label }}</td><td>{!! ($value === null || $value === '') ? '—' : nl2br(e((string) $value)) !!}</td></tr>
                @endforeach
            </table>
        @elseif (($s['type'] ?? '') === 'table')
            @if (count($s['rows']) === 0)
                <p class="muted">{{ $s['empty'] ?? 'Sin registros.' }}</p>
            @else
                <table>
                    <thead><tr>@foreach ($s['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($s['rows'] as $row)
                            <tr>@foreach ($row as $cell)<td>{!! ($cell === null || $cell === '') ? '—' : nl2br(e((string) $cell)) !!}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @endif
    @endforeach
</body>
</html>
