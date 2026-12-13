<?php

// Título, descripción y canonical (buscadores) de la home y del buscador /search. Una sola fuente: las vistas solo la consumen.
namespace App\Support;

use App\Models\Setting;
use App\Models\Specialty;

final class PageSeo
{
    private const TITLE_MAX = 60;

    /** @var array<string, array> la vista pide título, descripción y canonical: se arma una sola vez por petición */
    private static array $memo = [];

    /** Texto configurable: la llave «seo_<clave>» en settings manda; si no, el valor de arranque de config/seo.php. */
    public static function text(string $key): string
    {
        $stored = trim((string) Setting::get('seo_' . $key));

        return $stored !== '' ? $stored : (string) config("seo.defaults.{$key}");
    }

    /** Para las pruebas y para cuando cambia un ajuste dentro del mismo proceso. */
    public static function forget(): void
    {
        self::$memo = [];
    }

    /** @return array{title:string,description:string} */
    public static function home(): array
    {
        return ['title' => self::text('home_title'), 'description' => self::text('home_description')];
    }

    /**
     * Buscador. La especialidad solo cuenta si existe y está activa (el texto de la URL nunca llega al título tal cual).
     * El canonical conserva SOLO la especialidad: ciudad y otros filtros apuntan a la página de esa especialidad.
     *
     * @return array{title:string,description:string,canonical:string}
     */
    public static function search(mixed $specialtySlug): array
    {
        $slug = is_string($specialtySlug) ? trim($specialtySlug) : '';
        if (isset(self::$memo[$slug])) {
            return self::$memo[$slug];
        }
        $specialty = null;
        if ($slug !== '' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            try {
                $specialty = Specialty::query()->where('status', true)->where('slug', $slug)->first(['id', 'name', 'slug']);
            } catch (\Throwable) {
                $specialty = null;
            }
        }

        if (! $specialty) {
            return self::$memo[$slug] = [
                'title'       => self::text('search_title'),
                'description' => self::text('search_description'),
                'canonical'   => url('/search'),
            ];
        }

        $name  = trim((string) $specialty->name);
        $title = str_replace('{specialty}', $name, self::text('search_title_specialty'));
        if (mb_strlen($title) > self::TITLE_MAX) {
            $title = str_replace('{specialty}', $name, self::text('search_title_specialty_short'));
        }

        return self::$memo[$slug] = [
            'title'       => $title,
            'description' => str_replace('{specialty}', $name, self::text('search_description_specialty')),
            'canonical'   => url('/search') . '?specialty=' . $specialty->slug,
        ];
    }
}
