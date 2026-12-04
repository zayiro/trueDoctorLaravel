<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Appointment;
use App\Services\Countries\CountryCatalog;
use App\Services\Countries\CountryResolver;
use Illuminate\Http\Request;

/**
 * latam-fase3b: cuándo y cómo se muestra el país de quien atiende.
 *
 * Regla: solo se avisa cuando el profesional es de OTRO país conocido que el de referencia
 * (el de la ciudad buscada; si no hay, Colombia). Mientras todos sean de Colombia no se ve nada nuevo.
 * Todo es de solo lectura y nunca lanza: ante cualquier duda devuelve null y la pantalla queda como siempre.
 */
final class CountryDisplay
{
    /** País de referencia de quien mira: el de la ciudad que buscó (city_countryCode) si es un país del catálogo; si no, Colombia. */
    public static function viewerIso(?Request $request = null): string
    {
        try {
            $request ??= request();
            $iso = CountryCatalog::normalizeIso((string) $request->input('city_countryCode'));

            if ($iso !== null && CountryCatalog::find($iso) !== null) {
                return $iso;
            }
        } catch (\Throwable) {
            // sin petición (consola, colas): se usa el país por defecto
        }

        // latam-fase3c: sin ciudad buscada, el país del paciente que tiene la sesión iniciada
        try {
            $user = auth()->user();
            if ($user && $user->role === 'patient') {
                $own = CountryCatalog::normalizeIso((string) \App\Models\Patient::where('user_id', $user->id)->value('country_code'));
                if ($own !== null && CountryCatalog::find($own) !== null) {
                    return $own;
                }
            }
        } catch (\Throwable) {
            // sin sesión o sin base de datos: se usa el país por defecto
        }

        return CountryCatalog::DEFAULT_ISO;
    }

    /**
     * @return array{iso:string,name:string,currency:string}|null  null si es el mismo país, o si no es un país del catálogo.
     */
    public static function foreign(?string $providerIso, ?string $viewerIso = null): ?array
    {
        try {
            $p = CountryCatalog::normalizeIso((string) $providerIso);
            $v = CountryCatalog::normalizeIso((string) $viewerIso) ?? CountryCatalog::DEFAULT_ISO;

            if ($p === null || $p === $v) {
                return null;
            }

            $country = CountryCatalog::find($p);

            if ($country === null) {
                return null;
            }

            return ['iso' => $p, 'name' => (string) $country['name'], 'currency' => CountryCatalog::currency($p)];
        } catch (\Throwable) {
            return null;
        }
    }

    /** Igual que foreign(), a partir de un médico o clínica (modelo, fila o arreglo). */
    public static function foreignFor(mixed $owner, ?string $viewerIso = null): ?array
    {
        try {
            return self::foreign(CountryResolver::isoFor($owner), $viewerIso ?? self::viewerIso());
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Aviso de la vista previa de una cita: solo si el país de quien atiende y el del paciente son distintos.
     *
     * @return array{providerName:string,currency:string,zoneDiffers:bool,zoneLabel:string,localTime:string}|null
     */
    public static function appointmentNotice(Appointment $a): ?array
    {
        try {
            $prov = CountryCatalog::normalizeIso((string) $a->provider_country) ?? CountryCatalog::DEFAULT_ISO;
            $pat  = CountryCatalog::normalizeIso((string) $a->patient_country) ?? CountryCatalog::DEFAULT_ISO;

            if ($prov === $pat) {
                return null;
            }

            $country = CountryCatalog::find($prov);
            $starts  = $a->starts_at;
            $local   = $starts->copy()->setTimezone(CountryCatalog::timezone($pat));

            return [
                'providerName' => (string) ($country['name'] ?? $prov),
                'currency'     => Money::currency($a->currency),
                'zoneDiffers'  => $local->utcOffset() !== $starts->utcOffset(),
                'zoneLabel'    => 'UTC' . $starts->format('P'),
                'localTime'    => $local->format('g:i A'),
            ];
        } catch (\Throwable) {
            return null;
        }
    }
}
