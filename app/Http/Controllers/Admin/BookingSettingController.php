<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Appointments\BookingSettings as Settings;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * agenda-ajustes: pantalla de los valores de agenda (antes escritos en el código o en config/booking.php).
 * Solo guarda en la tabla `settings` a través de BookingSettings; las reglas y los textos viven allí.
 */
class BookingSettingController extends Controller
{
    /** Zonas que se ofrecen primero en la lista (las de Latinoamérica). */
    private const COMMON_ZONES = [
        'America/Bogota', 'America/Mexico_City', 'America/Lima', 'America/Santiago', 'America/Argentina/Buenos_Aires',
        'America/Sao_Paulo', 'America/Guayaquil', 'America/Caracas', 'America/La_Paz', 'America/Montevideo',
        'America/Asuncion', 'America/Panama', 'America/Costa_Rica', 'America/Guatemala', 'America/El_Salvador',
        'America/Tegucigalpa', 'America/Managua', 'America/Santo_Domingo', 'America/Havana',
    ];

    public function index(): View
    {
        $sections = [];
        foreach (Settings::FIELDS as $key => $field) {
            $sections[$field['section']][$key] = $field;
        }

        $current = Settings::timezone();
        $zones = self::COMMON_ZONES;
        if (!in_array($current, $zones, true)) {
            array_unshift($zones, $current);
        }

        return view('administrator.booking-settings.index', [
            'sections' => $sections,
            'values'   => Settings::values(),
            'zones'    => $zones,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        $names = [];

        foreach (Settings::FIELDS as $key => $field) {
            $names[$key] = mb_strtolower($field['label']);
            $rules[$key] = $key === 'timezone'
                ? ['required', 'string', Rule::in(DateTimeZone::listIdentifiers())]
                : ['required', 'integer', 'min:' . $field['min'], 'max:' . $field['max']];
        }

        $data = $request->validate($rules, [
            'integer' => 'El campo :attribute debe ser un número entero.',
            'min'     => 'El campo :attribute debe ser como mínimo :min.',
            'max'     => 'El campo :attribute debe ser como máximo :max.',
            'in'      => 'Elige una zona horaria de la lista.',
        ], $names);

        Settings::save($data);

        return back()->with('success', 'Ajustes de agenda guardados. Aplican desde ahora.');
    }
}
