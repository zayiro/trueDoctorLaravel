@props(['name', 'stroke' => 2])
{{-- Icono SVG en línea. La fuente única de los dibujos es App\Support\Icons. Uso: <x-ui-icon name="bolt" class="w-5 h-5 text-blue-600" /> (para Alpine usa x-bind:class="..."). --}}
{!! \App\Support\Icons::svg((string) $name, (string) $attributes->get('class', 'w-5 h-5'), (string) $attributes->except('class'), (float) $stroke) !!}
