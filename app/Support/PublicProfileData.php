<?php

namespace App\Support;

use App\Models\Doctor;
use App\Models\Plan;
use App\Models\Schedule;
use App\Services\Availability\AvailabilityQuery;
use App\Services\Availability\AvailabilityResolver;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Arma, en un solo lugar, todo lo que necesita la ficha pública del médico
 * (/partner-profile/{slug}). La vista solo pinta: no consulta ni calcula.
 *
 * Reglas:
 *  - Solo se afirma lo que está en la base de datos.
 *  - Lo que escribe el profesional (formación, seguros, redes…) se marca como "declarado".
 *  - Una sección vacía no se pinta (la vista la omite).
 */
class PublicProfileData
{
    /** Perfil con el que se muestra la banda "¿Eres médico?" a visitantes sin sesión. */
    public const EXAMPLE_SLUG = 'institucional-opendoctoronline';

    /** Mínimo de consultas completadas para mostrar la cifra como señal de confianza. */
    public const MIN_COMPLETED_TO_SHOW = 5;

    private const DAY_ORDER = [1, 2, 3, 4, 5, 6, 0];
    private const DAY_LABEL = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 0 => 'Dom'];
    private const LANGS = ['es' => 'Español', 'en' => 'Inglés', 'pt' => 'Portugués', 'fr' => 'Francés', 'de' => 'Alemán'];

    /**
     * @param AvailabilityResolver|null $availability null = no calcula la próxima cita (modo de respaldo).
     */
    public static function build(Doctor $doctor, ?AvailabilityResolver $availability, Collection $clinicAddresses, array $reviewSummary): array
    {
        $doctor->loadMissing(['user', 'specialties', 'settings', 'educations', 'insurances', 'expertises', 'clinics.user']);

        $settings = $doctor->settings;
        $name     = trim((string) ($doctor->user?->name ?? 'Especialista'));
        $title    = match ((string) $doctor->gender) {
            'female' => 'Dra.',
            'male'   => 'Dr.',
            default  => 'Dr(a).',
        };
        $fullName = $title . ' ' . $name;

        $specialties = $doctor->specialties->pluck('name')->filter()->values()->all();
        $primary     = $specialties[0] ?? 'Médico';

        $photo    = $doctor->user?->profile_photo_path;
        $photoUrl = $photo ? url(Storage::url($photo)) : null;

        $bio   = trim((string) $doctor->bio);
        $years = is_numeric($doctor->experience_years) ? (int) $doctor->experience_years : 0;

        $langCodes = is_array($doctor->languages) ? $doctor->languages : [];
        $languages = array_values(array_filter(array_map(fn ($c) => self::LANGS[$c] ?? null, $langCodes)));

        // Sedes propias activas
        $addresses = ($doctor->addresses ?? collect())->where('status', true)->values();
        $schedules = Schedule::query()
            ->where('doctor_id', $doctor->id)
            ->where('is_active', 1)
            ->orderBy('day')->orderBy('start_time')
            ->get()
            ->groupBy('address_id');

        $bookBase = route('partner.public.profile', ['slug' => $doctor->slug]);

        // Servicios y precios (pivote address_service)
        $offers = [];
        foreach ($addresses as $addr) {
            foreach ($addr->services as $service) {
                if (($service->active ?? true) === false) {
                    continue;
                }
                $offers[] = [
                    'service'  => (string) $service->name,
                    'price'    => (float) ($service->pivot->price ?? 0),
                    'duration' => (int) ($service->pivot->duration ?? 0),
                    'type'     => (string) $addr->type,
                    'place'    => (string) $addr->name,
                    'url'      => $bookBase . '?address_id=' . $addr->id,
                ];
            }
        }
        $prices    = array_filter(array_column($offers, 'price'), fn ($p) => $p > 0);
        $fromPrice = $prices ? min($prices) : null;
        $canBook   = count($offers) > 0;

        // Sedes y horarios
        $locations = [];
        $bookableIds = self::bookableAddressIds($doctor);
        foreach ($addresses as $addr) {
            $rowSchedules = $schedules->get($addr->id, collect());
            // Reservable: regla única en bookableAddressIds() (la misma que usa la pantalla de reserva).
            $canBookHere  = in_array((int) $addr->id, $bookableIds, true);
            $locations[]  = self::locationRow($addr, $rowSchedules, $bookBase . '?address_id=' . $addr->id, null, $canBookHere);
        }
        foreach ($clinicAddresses as $addr) {
            $url = $bookBase . '?address_id=' . $addr->id . '&from_clinic=' . $addr->clinic_id;
            $locations[] = self::locationRow($addr, $schedules->get($addr->id, collect()), $url, $addr->clinic?->user?->name);
        }

        $hasVirtual  = collect($offers)->contains(fn ($o) => $o['type'] === 'virtual');
        $hasPhysical = collect($offers)->contains(fn ($o) => $o['type'] === 'physical') || $clinicAddresses->isNotEmpty();

        // Próxima cita (mismo motor que el calendario de reserva)
        $next = ['available' => false, 'label' => null];
        if ($canBook && $availability) {
            $next = self::nextTurn($availability, (int) $doctor->id);
        }

        // Confianza
        $completed = (int) Cache::remember('profile.completed.' . $doctor->id, 600, fn () => $doctor->appointments()->where('status', 'completed')->count());
        $since     = $doctor->created_at ? $doctor->created_at->copy()->translatedFormat('F \d\e Y') : null;

        $clinics = $doctor->clinics->map(fn ($c) => $c->user?->name)->filter()->values()->all();
        $linkage = $clinics ? 'Staff de ' . implode(', ', $clinics) : 'Médico independiente';

        $educations = $doctor->educations->map(fn ($e) => [
            'type'        => ProfileExtras::EDUCATION_TYPES[$e->type] ?? 'Curso',
            'title'       => $e->title,
            'institution' => $e->institution,
            'year'        => $e->year,
        ])->all();

        $insurances   = $doctor->insurances->where('active', true)->pluck('name')->values()->all();
        $patientTypes = array_values(array_filter(array_map(
            fn ($k) => ProfileExtras::PATIENT_TYPES[$k] ?? null,
            is_array($doctor->patient_types) ? $doctor->patient_types : []
        )));

        $social = [];
        foreach ((is_array($doctor->social_links) ? $doctor->social_links : []) as $key => $url) {
            if (isset(ProfileExtras::SOCIAL[$key]) && is_string($url) && str_starts_with($url, 'https://')) {
                $social[] = ['label' => ProfileExtras::SOCIAL[$key]['label'], 'url' => $url];
            }
        }

        // Enfermedades y dolencias que declara atender (texto visible en la ficha: es lo que leen los buscadores)
        $expertises = $doctor->expertises->sortBy('id')->map(fn ($e) => [
            'name'     => \App\Support\ExpertiseText::name($e->disease_name),
            'symptoms' => \App\Support\ExpertiseText::parse($e->symptoms_keywords),
        ])->filter(fn ($e) => $e['name'] !== '')->values()->all();

        // Condiciones de la cita (ajustes del médico)
        $conditions = [];
        if ($settings) {
            $min = $settings->min_notice_hours;
            $max = $settings->max_advance_days;
            if ($min !== null && $max !== null) {
                $conditions[] = 'Puedes reservar con ' . self::plural((int) $min, 'hora', 'horas') . ' de anticipación y hasta ' . self::plural((int) $max, 'día', 'días') . ' hacia adelante.';
            }
            if ($settings->allow_patient_cancellation && $settings->cancellation_notice_hours !== null) {
                $conditions[] = 'Puedes cancelar hasta ' . self::plural((int) $settings->cancellation_notice_hours, 'hora', 'horas') . ' antes de la cita.';
            }
            if ($settings->allow_patient_rescheduling) {
                $conditions[] = 'Puedes reprogramar tu cita desde la plataforma.';
            }
        }
        $acceptsOnline = (bool) ($settings->accepts_online_payments ?? false);

        // Reseñas (solo cifras reales)
        $ratingCount = (int) ($reviewSummary['count'] ?? 0);
        $ratingAvg   = (float) ($reviewSummary['average'] ?? 0);

        $profileUrl = route('partner.profile.show', ['slug' => $doctor->slug]);

        $data = [
            'name'          => $name,
            'title'         => $title,
            'fullName'      => $fullName,
            'specialties'   => $specialties,
            'primary'       => $primary,
            'photoUrl'      => $photoUrl,
            'bio'           => $bio,
            'bioShort'      => mb_strlen($bio) > 520 ? rtrim(Str::limit($bio, 440, '')) . '…' : null,
            'years'         => $years,
            'languages'     => $languages,
            'license'       => trim((string) $doctor->medical_license),
            'linkage'       => $linkage,
            'completed'     => $completed >= self::MIN_COMPLETED_TO_SHOW ? $completed : null,
            'since'         => $since,
            'canBook'       => $canBook,
            'bookUrl'       => $bookBase,
            'fromPrice'     => $fromPrice,
            'fromPriceText' => $fromPrice ? self::money($fromPrice, $settings->currency ?? null) : null,
            'next'          => $next,
            'hasVirtual'    => $hasVirtual,
            'hasPhysical'   => $hasPhysical,
            'acceptsOnline' => $acceptsOnline,
            'offers'        => array_map(fn ($o) => $o + ['priceText' => $o['price'] > 0 ? self::money($o['price'], $settings->currency ?? null) : 'Consultar'], $offers),
            'agendaPendingText' => self::AGENDA_PENDING_TEXT,
            'locations'     => $locations,
            'educations'    => $educations,
            'insurances'    => $insurances,
            'expertises'    => $expertises,
            'patientTypes'  => $patientTypes,
            'social'        => $social,
            'conditions'    => $conditions,
            'ratingCount'   => $ratingCount,
            'ratingAvg'     => $ratingAvg,
            'profileUrl'    => $profileUrl,
            'isExample'     => $doctor->slug === self::EXAMPLE_SLUG,
        ];

        $data['faqs']    = self::faqs($data);
        $data['plans']   = $data['isExample'] ? self::plansComparison() : [];
        $data['jsonLd']  = self::jsonLd($doctor, $data);
        $data['metaTitle'] = $fullName . ' · ' . $primary . ' | Agenda tu cita en OpenDoctor';
        $data['metaDescription'] = self::metaDescription($data);

        return $data;
    }

    // ------------------------------------------------------------------ utilidades

    public static function money(float $n, ?string $currency = null): string
    {
        // latam-fase2c: COP igual que siempre; otra moneda con su formato y código.
        if ($currency !== null && \App\Support\Money::currency($currency) !== 'COP') {
            return \App\Support\Money::format($n, $currency);
        }

        return '$' . number_format($n, 0, ',', '.');
    }

    private static function plural(int $n, string $one, string $many): string
    {
        return $n . ' ' . ($n === 1 ? $one : $many);
    }

    private static function locationRow($addr, Collection $schedules, string $url, ?string $clinicName, bool $canBook = true): array
    {
        $lat = $addr->latitude;
        $lng = $addr->longitude;

        return [
            'type'       => (string) $addr->type,
            'name'       => (string) $addr->name,
            'address'    => $addr->type === 'physical' ? trim((string) $addr->address) : '',
            'city'       => $addr->city?->name,
            'clinic'     => $clinicName,
            'mapUrl'     => ($addr->type === 'physical' && $lat && $lng)
                ? 'https://www.google.com/maps/search/?api=1&query=' . $lat . ',' . $lng
                : null,
            'schedule'   => self::scheduleLines($schedules),
            'url'        => $url,
            'canBook'        => $canBook, // sede reservable (regla en build)
        ];
    }

    /** Aviso para el paciente cuando el médico aún no tiene agenda reservable. Único texto: lo usan la ficha y la pantalla de reserva. */
    public const AGENDA_PENDING_TEXT = 'Aún está configurando su agenda. Escríbele y te avisa cuando tenga horarios disponibles.';

    /**
     * Ids de las sedes propias de un médico donde el paciente SÍ puede reservar: sede activa, con al menos un servicio
     * activo y con horarios activos. Única regla de «sede reservable»: la ficha (build) y la reserva la consumen.
     *
     * @return int[]
     */
    public static function bookableAddressIds(Doctor $doctor): array
    {
        return self::bookableAddressesByDoctor([(int) $doctor->id])[(int) $doctor->id] ?? [];
    }

    /**
     * La misma regla para varios médicos con UNA consulta (el buscador la usa para no consultar médico por médico).
     *
     * @param  int[] $doctorIds
     * @return array<int, int[]> doctor_id => ids de sus sedes reservables (sin entrada si no tiene ninguna)
     */
    public static function bookableAddressesByDoctor(array $doctorIds): array
    {
        $doctorIds = array_values(array_unique(array_map('intval', $doctorIds)));
        if (!$doctorIds) {
            return [];
        }

        $rows = \Illuminate\Support\Facades\DB::table('addresses as a')
            ->join('address_service as asv', 'asv.address_id', '=', 'a.id')
            ->join('services as s', 's.id', '=', 'asv.service_id')
            ->join('schedules as sc', function ($j) {
                $j->on('sc.address_id', '=', 'a.id')->on('sc.doctor_id', '=', 'a.doctor_id');
            })
            ->whereIn('a.doctor_id', $doctorIds)->whereNull('a.clinic_id')
            ->where('a.status', true)->whereNull('a.deleted_at')
            ->where('s.active', true)->where('sc.is_active', 1)
            ->select('a.doctor_id', 'a.id')->distinct()->get();

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->doctor_id][] = (int) $r->id;
        }

        return $out;
    }

    /**
     * Agrupa los horarios por franja y compacta los días seguidos:
     * Lun–Vie 7:00 AM – 6:00 PM · Sáb 8:00 AM – 12:00 PM.
     *
     * @param iterable $schedules objetos con day, start_time y end_time
     * @return array<int, array{days: string, hours: string}>
     */
    public static function scheduleLines(iterable $schedules): array
    {
        $groups = [];
        foreach ($schedules as $s) {
            $day = (int) $s->day === 7 ? 0 : (int) $s->day;
            $key = substr((string) $s->start_time, 0, 5) . '|' . substr((string) $s->end_time, 0, 5);
            $groups[$key][$day] = true;
        }

        $lines = [];
        foreach ($groups as $key => $days) {
            [$start, $end] = explode('|', $key);

            $runs = [];
            $run  = [];
            foreach (self::DAY_ORDER as $d) {
                if (isset($days[$d])) {
                    $run[] = $d;
                } elseif ($run) {
                    $runs[] = $run;
                    $run = [];
                }
            }
            if ($run) {
                $runs[] = $run;
            }

            $labels = array_map(function (array $r) {
                if (count($r) === 1) {
                    return self::DAY_LABEL[$r[0]];
                }
                if (count($r) === 2) {
                    return self::DAY_LABEL[$r[0]] . ' y ' . self::DAY_LABEL[$r[1]];
                }

                return self::DAY_LABEL[$r[0]] . '–' . self::DAY_LABEL[end($r)];
            }, $runs);

            $first = PHP_INT_MAX;
            foreach (array_keys($days) as $d) {
                $first = min($first, (int) array_search($d, self::DAY_ORDER, true));
            }

            $lines[] = [
                'sort'  => $first . $start,
                'days'  => implode(', ', $labels),
                'hours' => date('g:i A', strtotime($start)) . ' – ' . date('g:i A', strtotime($end)),
            ];
        }

        usort($lines, fn ($a, $b) => strcmp($a['sort'], $b['sort']));

        return array_map(fn ($l) => ['days' => $l['days'], 'hours' => $l['hours']], $lines);
    }

    /**
     * Próximo turno libre. No usa AvailabilityResolver::nextSlot() a propósito (guarda objetos Slot en caché y
     * pueden volver rotos): usa enabledDates() + slotsForDay(), igual que el calendario de reserva.
     */
    private static function nextTurn(AvailabilityResolver $resolver, int $doctorId): array
    {
        $none = ['available' => false, 'label' => 'Sin turnos en los próximos 14 días'];

        try {
            $now   = Carbon::now(\App\Support\Tz::business()); // latam-fase3a
            $query = new AvailabilityQuery([$doctorId], null);
            $dates = array_values($resolver->enabledDates(
                $query,
                $now->copy()->startOfDay(),
                $now->copy()->addDays(14)->startOfDay()
            ));

            foreach (array_slice($dates, 0, 3) as $date) {
                $day = Carbon::parse($date, $now->getTimezone())->startOfDay();

                foreach ($resolver->slotsForDay($query, $day) as $slot) {
                    if (! $slot->isAvailable()) {
                        continue;
                    }
                    $time = $slot->start->format('g:i A');

                    if ($day->isSameDay($now)) {
                        return ['available' => true, 'label' => 'Hoy ' . $time];
                    }
                    if ($day->isSameDay($now->copy()->addDay())) {
                        return ['available' => true, 'label' => 'Mañana ' . $time];
                    }

                    return ['available' => true, 'label' => $day->translatedFormat('D d M') . ' · ' . $time];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Ficha pública: no se pudo calcular la próxima cita', ['doctor_id' => $doctorId, 'error' => $e->getMessage()]);
        }

        return $none;
    }

    /** Preguntas frecuentes armadas SOLO con datos reales. */
    private static function faqs(array $d): array
    {
        $faqs = [];
        $who  = $d['fullName'];

        if ($d['offers']) {
            $lines = array_map(
                fn ($o) => $o['service'] . ': ' . $o['priceText'] . ($o['duration'] ? ' (' . $o['duration'] . ' min)' : ''),
                $d['offers']
            );
            $faqs[] = ['q' => "¿Cuánto cuesta una consulta con {$who}?", 'a' => implode('. ', $lines) . '.'];
        }

        if ($d['hasVirtual'] || $d['hasPhysical']) {
            $mods = [];
            if ($d['hasVirtual']) {
                $mods[] = 'telemedicina (videollamada)';
            }
            if ($d['hasPhysical']) {
                $mods[] = 'consulta presencial';
            }
            $faqs[] = ['q' => "¿{$who} atiende por telemedicina o presencial?", 'a' => 'Atiende por ' . implode(' y ', $mods) . '. Al reservar eliges la modalidad y la sede.'];
        }

        $sched = [];
        foreach ($d['locations'] as $loc) {
            foreach ($loc['schedule'] as $l) {
                $sched[] = $l['days'] . ' ' . $l['hours'];
            }
        }
        if ($sched) {
            $faqs[] = ['q' => "¿Cuáles son los horarios de atención de {$who}?", 'a' => implode('; ', array_unique($sched)) . '. La disponibilidad exacta de cada día se ve en el calendario de reserva.'];
        }

        if ($d['canBook']) {
            $faqs[] = ['q' => '¿Cómo agendo una cita?', 'a' => 'Pulsa «Agendar cita», elige la sede y el servicio, y selecciona fecha y hora en el calendario. Recibirás la confirmación por correo y recordatorios por correo y SMS.'];
        }

        $cancel = array_values(array_filter($d['conditions'], fn ($c) => str_contains($c, 'cancelar') || str_contains($c, 'reprogramar')));
        if ($cancel) {
            $faqs[] = ['q' => '¿Puedo cancelar o reprogramar mi cita?', 'a' => implode(' ', $cancel)];
        }

        if ($d['insurances']) {
            $faqs[] = ['q' => '¿Con qué seguros o EPS trabaja?', 'a' => 'Según lo declarado por el profesional: ' . implode(', ', $d['insurances']) . '. Confirma la cobertura de tu plan antes de reservar.'];
        }

        if ($d['years'] > 0) {
            $faqs[] = ['q' => "¿Cuántos años de experiencia tiene {$who}?", 'a' => "Declara {$d['years']} años de experiencia profesional."];
        }

        if ($d['languages']) {
            $faqs[] = ['q' => '¿En qué idiomas atiende?', 'a' => implode(', ', $d['languages']) . '.'];
        }

        return $faqs;
    }

    private static function metaDescription(array $d): string
    {
        $parts = ["Agenda tu cita con {$d['fullName']}, {$d['primary']}."];
        if ($d['hasVirtual']) {
            $parts[] = 'Telemedicina' . ($d['hasPhysical'] ? ' y consulta presencial.' : '.');
        } elseif ($d['hasPhysical']) {
            $parts[] = 'Consulta presencial.';
        }
        if ($d['fromPriceText']) {
            $parts[] = 'Desde ' . $d['fromPriceText'] . '.';
        }
        if ($d['ratingCount'] > 0) {
            $parts[] = number_format($d['ratingAvg'], 1) . '/5 en ' . $d['ratingCount'] . ' ' . ($d['ratingCount'] === 1 ? 'reseña' : 'reseñas') . '.';
        }

        return Str::limit(implode(' ', $parts), 158, '…');
    }

    /** Datos estructurados de Google: Physician (+ FAQPage si hay preguntas). Devuelve HTML de <script>. */
    private static function jsonLd(Doctor $doctor, array $d): string
    {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;

        $physician = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Physician',
            'name'        => $d['fullName'],
            'url'         => $d['profileUrl'],
            'description' => Str::limit(strip_tags($d['bio'] ?: ($d['fullName'] . ', ' . $d['primary'] . '.')), 300),
        ];
        if ($d['photoUrl']) {
            $physician['image'] = $d['photoUrl'];
        }
        if ($d['languages']) {
            $physician['knowsLanguage'] = $d['languages'];
        }
        if ($d['ratingCount'] > 0) {
            $physician['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => $d['ratingAvg'],
                'reviewCount' => $d['ratingCount'],
                'bestRating'  => 5,
            ];
        }
        if ($d['social']) {
            $physician['sameAs'] = array_column($d['social'], 'url');
        }
        if ($d['expertises']) {
            $physician['knowsAbout'] = array_column($d['expertises'], 'name');
        }
        $physical = collect($d['locations'])->firstWhere('type', 'physical');
        if ($physical && $physical['address']) {
            $physician['address'] = array_filter([
                '@type'           => 'PostalAddress',
                'streetAddress'   => $physical['address'],
                'addressLocality' => $physical['city'],
                'addressCountry'  => 'CO',
            ]);
        }

        $html = '<script type="application/ld+json">' . json_encode($physician, $flags) . '</script>';

        if ($d['faqs']) {
            $faq = [
                '@context'   => 'https://schema.org',
                '@type'      => 'FAQPage',
                'mainEntity' => array_map(fn ($f) => [
                    '@type'          => 'Question',
                    'name'           => $f['q'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                ], $d['faqs']),
            ];
            $html .= '<script type="application/ld+json">' . json_encode($faq, $flags) . '</script>';
        }

        return $html;
    }

    /** Planes de médico (datos reales de la tabla plans) para la tira "Gratis vs de pago". */
    private static function plansComparison(): array
    {
        try {
            return Plan::query()
                ->where('applicable_role', 'doctor')->where('active', true)
                ->orderBy('price')->get()
                ->map(fn ($p) => [
                    'name'         => $p->name,
                    'price'        => (float) $p->price > 0
                        ? self::money((float) $p->price) . ((int) $p->duration_days >= 360 ? ' al año' : '')
                        : 'Gratis',
                    'telemedicine' => (bool) $p->has_telemedicine,
                    'addresses'    => (int) $p->max_addresses,
                    'services'     => (int) $p->max_services,
                    'appointments' => (int) $p->max_appointments_per_year >= 9999
                        ? 'Ilimitadas'
                        : (string) (int) $p->max_appointments_per_year,
                ])->all();
        } catch (\Throwable $e) {
            return [];
        }
    }
}
