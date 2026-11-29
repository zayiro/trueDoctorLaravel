<?php

namespace App\Support;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Insurance;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Datos extra del perfil público que declara el profesional o la clínica:
 * formación, seguros/EPS, tipos de paciente y redes sociales.
 * Centraliza catálogos, validación, guardado y el medidor de completitud.
 */
class ProfileExtras
{
    public const MAX_EDUCATIONS = 8;

    /** Redes permitidas: clave => etiqueta, ejemplo y dominios válidos (vacío = cualquier dominio). */
    public const SOCIAL = [
        'website'   => ['label' => 'Sitio web',  'placeholder' => 'https://tusitio.com',                'domains' => []],
        'instagram' => ['label' => 'Instagram',  'placeholder' => 'https://instagram.com/tu_usuario',   'domains' => ['instagram.com']],
        'facebook'  => ['label' => 'Facebook',   'placeholder' => 'https://facebook.com/tu.pagina',     'domains' => ['facebook.com', 'fb.com']],
        'linkedin'  => ['label' => 'LinkedIn',   'placeholder' => 'https://linkedin.com/in/tu-perfil',  'domains' => ['linkedin.com']],
        'tiktok'    => ['label' => 'TikTok',     'placeholder' => 'https://tiktok.com/@tu_usuario',     'domains' => ['tiktok.com']],
        'youtube'   => ['label' => 'YouTube',    'placeholder' => 'https://youtube.com/@tu_canal',      'domains' => ['youtube.com', 'youtu.be']],
        'x'         => ['label' => 'X (Twitter)', 'placeholder' => 'https://x.com/tu_usuario',          'domains' => ['x.com', 'twitter.com']],
    ];

    public const PATIENT_TYPES = [
        'ninos'          => 'Niños',
        'adolescentes'   => 'Adolescentes',
        'adultos'        => 'Adultos',
        'adultos_mayores' => 'Adultos mayores',
        'embarazadas'    => 'Mujeres embarazadas',
        'deportistas'    => 'Deportistas',
    ];

    public const EDUCATION_TYPES = [
        'pregrado'        => 'Pregrado / Medicina',
        'especializacion' => 'Especialización',
        'subespecialidad' => 'Subespecialidad',
        'maestria'        => 'Maestría',
        'doctorado'       => 'Doctorado',
        'curso'           => 'Curso / Diplomado',
        'certificacion'   => 'Certificación',
    ];

    // ------------------------------------------------------------------
    // Enlaces sociales
    // ------------------------------------------------------------------

    /**
     * Devuelve la URL normalizada (https, sin fragmento) o null si no es válida
     * para esa red. Rechaza esquemas raros (javascript:, mailto:), puertos,
     * usuario:clave, IPs, espacios y caracteres peligrosos.
     */
    public static function normalizeUrl(string $key, ?string $raw): ?string
    {
        $raw = trim((string) $raw);

        if ($raw === '' || strlen($raw) > 200 || ! isset(self::SOCIAL[$key])) {
            return null;
        }
        if (preg_match('/\s/', $raw) || preg_match('/[<>"\'`\\\\]/', $raw)) {
            return null;
        }

        if (! preg_match('#^[a-z][a-z0-9+.\-]*://#i', $raw)) {
            // Sin esquema: cualquier ":" antes de la primera "/" es javascript:, mailto:, host:puerto…
            if (preg_match('#^[^/]*:#', $raw)) {
                return null;
            }
            $raw = 'https://' . $raw;
        }

        $p = parse_url($raw);
        if ($p === false || empty($p['host']) || ! in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }
        if (isset($p['port']) || isset($p['user']) || isset($p['pass'])) {
            return null;
        }

        $host = rtrim(strtolower($p['host']), '.');
        if (filter_var($host, FILTER_VALIDATE_IP) || ! preg_match('/^([a-z0-9-]+\.)+[a-z]{2,}$/', $host)) {
            return null;
        }

        $domains = self::SOCIAL[$key]['domains'];
        if ($domains) {
            $h = preg_replace('/^www\./', '', $host);
            $ok = false;
            foreach ($domains as $d) {
                if ($h === $d || str_ends_with($h, '.' . $d)) {
                    $ok = true;
                    break;
                }
            }
            if (! $ok) {
                return null;
            }
        }

        $url = 'https://' . $host . ($p['path'] ?? '') . (isset($p['query']) ? '?' . $p['query'] : '');

        return strlen($url) <= 200 ? $url : null;
    }

    /** Solo las redes con enlace válido; el resto se descarta. */
    public static function cleanSocial(array $input): array
    {
        $out = [];
        foreach (array_keys(self::SOCIAL) as $key) {
            $url = self::normalizeUrl($key, isset($input[$key]) ? (string) $input[$key] : '');
            if ($url !== null) {
                $out[$key] = $url;
            }
        }

        return $out;
    }

    public static function socialRule(string $key): \Closure
    {
        return function ($attribute, $value, $fail) use ($key) {
            if ($value === null || trim((string) $value) === '') {
                return;
            }
            if (self::normalizeUrl($key, (string) $value) === null) {
                $fail('El enlace de ' . self::SOCIAL[$key]['label'] . ' no es válido. Escribe la dirección completa, por ejemplo ' . self::SOCIAL[$key]['placeholder'] . '.');
            }
        };
    }

    // ------------------------------------------------------------------
    // Validación
    // ------------------------------------------------------------------

    public static function rules(string $who): array
    {
        $rules = [
            'insurances'      => ['nullable', 'array'],
            'insurances.*'    => ['integer', 'exists:insurances,id'],
            'social'          => ['nullable', 'array'],
        ];

        foreach (array_keys(self::SOCIAL) as $key) {
            $rules['social.' . $key] = ['nullable', 'string', 'max:200', self::socialRule($key)];
        }

        if ($who === 'doctor') {
            $rules += [
                'educations'               => ['nullable', 'array', 'max:' . self::MAX_EDUCATIONS],
                'educations.*.type'        => ['nullable', 'in:' . implode(',', array_keys(self::EDUCATION_TYPES))],
                'educations.*.title'       => ['nullable', 'string', 'max:120'],
                'educations.*.institution' => ['nullable', 'string', 'max:120'],
                'educations.*.year'        => ['nullable', 'integer', 'min:1950', 'max:' . (int) date('Y')],
                'patient_types'            => ['nullable', 'array'],
                'patient_types.*'          => ['string', 'in:' . implode(',', array_keys(self::PATIENT_TYPES))],
            ];
        }

        return $rules;
    }

    public static function messages(): array
    {
        return [
            'educations.max'                 => 'Puedes registrar hasta ' . self::MAX_EDUCATIONS . ' estudios.',
            'educations.*.title.max'         => 'El título de un estudio no puede superar 120 caracteres.',
            'educations.*.institution.max'   => 'El nombre de la institución no puede superar 120 caracteres.',
            'educations.*.year.integer'      => 'El año de un estudio debe ser un número.',
            'educations.*.year.min'          => 'El año de un estudio no puede ser anterior a 1950.',
            'educations.*.year.max'          => 'El año de un estudio no puede ser posterior al actual.',
            'insurances.*.exists'            => 'Una de las aseguradoras seleccionadas no es válida.',
            'patient_types.*.in'             => 'Uno de los tipos de paciente seleccionados no es válido.',
            'social.*.max'                   => 'Un enlace de redes sociales no puede superar 200 caracteres.',
        ];
    }

    // ------------------------------------------------------------------
    // Guardado
    // ------------------------------------------------------------------

    private static function activeInsuranceIds(Request $request): array
    {
        $ids = array_values(array_unique(array_map('intval', (array) $request->input('insurances', []))));

        return $ids ? Insurance::whereIn('id', $ids)->where('active', true)->pluck('id')->all() : [];
    }

    public static function saveDoctor(Doctor $doctor, Request $request): void
    {
        DB::transaction(function () use ($doctor, $request) {
            $types = array_values(array_intersect(
                array_keys(self::PATIENT_TYPES),
                array_map('strval', (array) $request->input('patient_types', []))
            ));

            $doctor->forceFill([
                'social_links'  => self::cleanSocial((array) $request->input('social', [])) ?: null,
                'patient_types' => $types ?: null,
            ])->save();

            // Solo se toca la formación si el formulario realmente la cargó (evita borrarla si falla Alpine).
            if ($request->has('educations_touched')) {
                $doctor->educations()->delete();

                $sort = 0;
                foreach ((array) $request->input('educations', []) as $row) {
                    if (! is_array($row) || $sort >= self::MAX_EDUCATIONS) {
                        continue;
                    }
                    $title = trim((string) ($row['title'] ?? ''));
                    if ($title === '') {
                        continue;
                    }
                    $type = (string) ($row['type'] ?? '');
                    $institution = trim((string) ($row['institution'] ?? ''));
                    $year = (int) ($row['year'] ?? 0);

                    $doctor->educations()->create([
                        'type'        => isset(self::EDUCATION_TYPES[$type]) ? $type : 'curso',
                        'title'       => mb_substr($title, 0, 120),
                        'institution' => $institution !== '' ? mb_substr($institution, 0, 120) : null,
                        'year'        => $year >= 1950 && $year <= (int) date('Y') ? $year : null,
                        'sort'        => $sort++,
                    ]);
                }
            }

            $doctor->insurances()->sync(self::activeInsuranceIds($request));
        });
    }

    public static function saveClinic(Clinic $clinic, Request $request): void
    {
        DB::transaction(function () use ($clinic, $request) {
            $clinic->forceFill([
                'social_links' => self::cleanSocial((array) $request->input('social', [])) ?: null,
            ])->save();

            $clinic->insurances()->sync(self::activeInsuranceIds($request));
        });
    }

    // ------------------------------------------------------------------
    // Medidor de completitud (para el panel del profesional)
    // ------------------------------------------------------------------

    private static function result(array $items, ?string $upsell): array
    {
        $percent = 0;
        $missing = [];
        foreach ($items as [$label, $weight, $done, $tip]) {
            if ($done) {
                $percent += $weight;
            } else {
                $missing[] = ['label' => $label, 'tip' => $tip, 'weight' => $weight];
            }
        }
        usort($missing, fn ($a, $b) => $b['weight'] <=> $a['weight']);

        return ['percent' => min(100, $percent), 'missing' => $missing, 'upsell' => $upsell];
    }

    private static function upsell($settings, string $role, bool $hasPhysical): ?string
    {
        if (! $settings || empty($settings->plan_id) || $hasPhysical) {
            return null;
        }
        $own = Plan::find($settings->plan_id);
        if (! $own || (int) $own->max_addresses > 0) {
            return null;
        }
        $up = Plan::where('applicable_role', $role)->where('active', true)
            ->where('max_addresses', '>', 0)->orderBy('price')->first();
        if (! $up) {
            return null;
        }

        return $role === 'clinic'
            ? "Con el plan {$up->name} tu clínica puede publicar hasta {$up->max_addresses} sedes físicas, con mapa, en su perfil público."
            : "Con el plan {$up->name} puedes publicar hasta {$up->max_addresses} consultorios físicos, con mapa, en tu perfil público.";
    }

    public static function doctorCompleteness(Doctor $d): array
    {
        $d->loadMissing(['user', 'specialties', 'educations', 'insurances', 'addresses.services', 'settings']);

        $langs = is_array($d->languages) ? $d->languages : [];
        $addresses = $d->addresses->where('status', true);
        $offering = $addresses->contains(fn ($a) => $a->services->isNotEmpty());
        $hasPhysical = $addresses->where('type', 'physical')->isNotEmpty();
        $social = is_array($d->social_links) ? $d->social_links : [];
        $types = is_array($d->patient_types) ? $d->patient_types : [];

        $items = [
            ['Foto de perfil',         15, filled($d->user?->profile_photo_path), 'Sube una foto: los perfiles con foto generan más confianza.'],
            ['Biografía',              15, mb_strlen(trim((string) $d->bio)) >= 150, 'Cuéntales tu enfoque en al menos 150 caracteres.'],
            ['Especialidades',         10, $d->specialties->isNotEmpty(), 'Marca tus especialidades.'],
            ['Idiomas',                 5, count($langs) > 0, 'Indica en qué idiomas atiendes.'],
            ['Años de experiencia',     5, filled($d->experience_years), 'Agrega tus años de experiencia.'],
            ['Formación',              15, $d->educations->isNotEmpty(), 'Agrega tus estudios: universidad, especialización, cursos.'],
            ['Seguros y EPS',          10, $d->insurances->isNotEmpty(), 'Marca con qué seguros o EPS trabajas.'],
            ['Tipos de paciente',       5, count($types) > 0, 'Indica a qué pacientes atiendes.'],
            ['Redes y sitio web',       5, count($social) > 0, 'Agrega tu sitio web o redes profesionales.'],
            ['Servicios y horarios',   15, $offering, 'Configura al menos un servicio con precio en una sede.'],
        ];

        return self::result($items, self::upsell($d->settings, 'doctor', $hasPhysical));
    }

    public static function clinicCompleteness(Clinic $c): array
    {
        $c->loadMissing(['specialties', 'insurances', 'settings']);

        $langs = is_array($c->languages) ? $c->languages : [];
        $social = is_array($c->social_links) ? $c->social_links : [];
        $hasPhysical = $c->addresses()->where('type', 'physical')->exists();

        $items = [
            ['Reseña de la clínica',   25, mb_strlen(trim((string) $c->bio)) >= 150, 'Describe tu clínica en al menos 150 caracteres.'],
            ['Especialidades',         20, $c->specialties->isNotEmpty(), 'Marca las especialidades habilitadas.'],
            ['Idiomas',                10, count($langs) > 0, 'Indica en qué idiomas atiende tu staff.'],
            ['Años de trayectoria',    10, filled($c->experience_years), 'Agrega los años de trayectoria.'],
            ['Seguros y EPS',          20, $c->insurances->isNotEmpty(), 'Marca con qué seguros o EPS trabaja la clínica.'],
            ['Redes y sitio web',      15, count($social) > 0, 'Agrega el sitio web o las redes de la clínica.'],
        ];

        return self::result($items, self::upsell($c->settings, 'clinic', $hasPhysical));
    }
}
