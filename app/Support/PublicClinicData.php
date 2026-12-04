<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Schedule;
use App\Services\Availability\AvailabilityQuery;
use App\Services\Availability\AvailabilityResolver;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Arma lo que necesita la ficha pública de una clínica (/partner-profile/{slug-de-clínica}).
 * La vista solo pinta. Solo se afirma lo que está en la base de datos; lo que escribe la clínica
 * (seguros, redes) se marca como "declarado". Una sección vacía no se pinta.
 */
class PublicClinicData
{
    private const LANGS = ['es' => 'Español', 'en' => 'Inglés', 'pt' => 'Portugués', 'fr' => 'Francés', 'de' => 'Alemán'];
    private const MAX_TEAM = 24;
    private const MAX_NEXT = 12;
    private const MAX_OFFERS = 12;

    /**
     * @param AvailabilityResolver|null $availability null = no calcula próximos turnos (modo de respaldo).
     * @param bool $preview true = el dueño o un administrador mira la ficha antes de que sea pública.
     */
    public static function build(Clinic $clinic, ?AvailabilityResolver $availability, bool $preview, array $reviewSummary): array
    {
        $clinic->loadMissing(['user', 'settings', 'insurances']);

        $name  = trim((string) ($clinic->user?->name ?? 'Clínica'));
        $photo = $clinic->user?->profile_photo_path;
        $photoUrl = $photo ? url(Storage::url($photo)) : null;

        $bio   = trim((string) $clinic->bio);
        $years = is_numeric($clinic->experience_years) ? (int) $clinic->experience_years : 0;

        $langCodes = is_array($clinic->languages) ? $clinic->languages : [];
        $languages = array_values(array_filter(array_map(fn ($c) => self::LANGS[$c] ?? null, $langCodes)));

        // Sedes activas
        $addresses = $clinic->addresses()->where('status', true)->with('city')->orderBy('id')->get();
        $addrIds   = $addresses->pluck('id')->all();

        // Equipo: médicos aprobados en la clínica (en vista previa se ignora "activo")
        $members = $clinic->doctors()
            ->where('clinic_doctor.status', 'approved')
            ->where('doctors.validation_status', 'approved')
            ->when(! $preview, fn ($q) => $q->where('doctors.active', true))
            ->with(['user', 'specialties'])
            ->get()
            ->sortBy(fn ($d) => (($d->pivot->relationship ?? '') === 'own' ? '0' : '1') . mb_strtolower((string) ($d->user?->name ?? '')))
            ->values();
        $docIds = $members->pluck('id')->all();

        $schedules = ($docIds && $addrIds)
            ? Schedule::query()->whereIn('doctor_id', $docIds)->whereIn('address_id', $addrIds)->where('is_active', 1)->get()
            : collect();
        $schedByDoc  = $schedules->groupBy('doctor_id');
        $schedByAddr = $schedules->groupBy('address_id');

        $team = [];
        $specCount = [];
        $nextBudget = self::MAX_NEXT;
        foreach ($members as $doc) {
            if (count($team) >= self::MAX_TEAM) {
                break;
            }
            $slug = trim((string) $doc->slug);
            if ($slug === '') {
                continue;
            }

            $title = match ((string) $doc->gender) {
                'female' => 'Dra.',
                'male'   => 'Dr.',
                default  => 'Dr(a).',
            };
            $docName = trim((string) ($doc->user?->name ?? 'Especialista'));
            $specs   = $doc->specialties->pluck('name')->filter()->values()->all();
            foreach ($specs as $s) {
                $specCount[$s] = ($specCount[$s] ?? 0) + 1;
            }

            $docScheds = $schedByDoc->get($doc->id, collect());
            $canBook   = $docScheds->isNotEmpty();
            $addrId    = $docScheds->pluck('address_id')->first();

            $next = ['available' => false, 'label' => null];
            if ($canBook && $availability && $nextBudget > 0) {
                $nextBudget--;
                $next = self::nextTurn($availability, (int) $doc->id, (int) $clinic->id);
            }

            $p = $doc->user?->profile_photo_path;
            $team[] = [
                'name'        => $docName,
                'fullName'    => $title . ' ' . $docName,
                'photoUrl'    => $p ? url(Storage::url($p)) : null,
                'specialties' => $specs,
                'own'         => ($doc->pivot->relationship ?? '') === 'own',
                'ratingAvg'   => (int) ($doc->reviews_count ?? 0) > 0 ? (float) $doc->rating : null,
                'ratingCount' => (int) ($doc->reviews_count ?? 0),
                'profileUrl'  => route('partner.profile.show', ['slug' => $slug]),
                'canBook'     => $canBook,
                'bookUrl'     => $canBook
                    ? route('partner.public.profile', ['slug' => $slug, 'from_clinic' => $clinic->id, 'address_id' => $addrId])
                    : null,
                'next'        => $next,
            ];
        }
        arsort($specCount);
        $specialtyChips = array_keys($specCount);
        $teamCount = $members->count();
        $canBookAny = (bool) collect($team)->firstWhere('canBook', true);

        // Servicios y precios (pivote address_service, agregados a nivel de clínica)
        $rows = $addrIds
            ? DB::table('address_service as asv')
                ->join('services as s', 's.id', '=', 'asv.service_id')
                ->whereIn('asv.address_id', $addrIds)
                ->where('s.active', true)
                ->select('s.id', 's.name', 's.type', 'asv.price', 'asv.duration')
                ->get()
            : collect();

        $offers = [];
        foreach ($rows->groupBy('id') as $grp) {
            $first  = $grp->first();
            $prices = $grp->pluck('price')->map(fn ($p) => (float) $p)->filter(fn ($p) => $p > 0);
            $min    = $prices->min();
            $max    = $prices->max();
            $dur    = $grp->pluck('duration')->map(fn ($d) => (int) $d)->filter(fn ($d) => $d > 0)->min();
            $types  = $grp->pluck('type')->unique()->values()->all();

            $offers[] = [
                'service'   => (string) $first->name,
                'min'       => $min,
                'priceText' => $min === null ? 'Consultar' : ($min == $max ? PublicProfileData::money($min) : 'Desde ' . PublicProfileData::money($min)),
                'duration'  => $dur ?: null,
                'mode'      => count($types) > 1 ? 'Presencial y telemedicina' : (($types[0] ?? '') === 'virtual' ? 'Telemedicina' : 'Presencial'),
                'hasVirtual' => in_array('virtual', $types, true),
                'hasPhysical' => in_array('physical', $types, true),
            ];
        }
        usort($offers, fn ($a, $b) => strcmp(mb_strtolower($a['service']), mb_strtolower($b['service'])));
        $offersTotal = count($offers);
        $offers = array_slice($offers, 0, self::MAX_OFFERS);

        $prices    = array_filter(array_column($offers, 'min'), fn ($p) => $p !== null && $p > 0);
        $fromPrice = $prices ? min($prices) : null;

        $hasVirtual  = collect($offers)->contains(fn ($o) => $o['hasVirtual']);
        $hasPhysical = collect($offers)->contains(fn ($o) => $o['hasPhysical']) || $addresses->where('type', 'physical')->isNotEmpty();

        // Sedes y horarios (rango en que hay médicos del equipo atendiendo)
        $locations = [];
        $virtualDone = false;
        foreach ($addresses as $addr) {
            if ($addr->type === 'virtual') {
                if ($virtualDone) {
                    continue;
                }
                $virtualDone = true;
                $locations[] = ['type' => 'virtual', 'name' => 'Telemedicina', 'address' => '', 'city' => null, 'mapUrl' => null, 'schedule' => [], 'doctors' => 0];
                continue;
            }
            $rowsA = $schedByAddr->get($addr->id, collect());
            $lat = $addr->latitude;
            $lng = $addr->longitude;
            $locations[] = [
                'type'     => 'physical',
                'name'     => (string) $addr->name,
                'address'  => trim((string) $addr->address),
                'city'     => $addr->city?->name,
                'mapUrl'   => ($lat && $lng) ? 'https://www.google.com/maps/search/?api=1&query=' . $lat . ',' . $lng : null,
                'schedule' => PublicProfileData::scheduleLines(self::envelope($rowsA)),
                'doctors'  => $rowsA->pluck('doctor_id')->unique()->count(),
            ];
        }
        $physicalCount = collect($locations)->where('type', 'physical')->count();

        // Declarado por la clínica
        $insurances = $clinic->insurances->where('active', true)->pluck('name')->values()->all();
        $social = [];
        foreach ((is_array($clinic->social_links) ? $clinic->social_links : []) as $key => $url) {
            if (isset(ProfileExtras::SOCIAL[$key]) && is_string($url) && str_starts_with($url, 'https://')) {
                $social[] = ['label' => ProfileExtras::SOCIAL[$key]['label'], 'url' => $url];
            }
        }

        // Condiciones de la cita (ajustes de la clínica)
        $settings   = $clinic->settings;
        $conditions = [];
        if ($settings) {
            if ($settings->min_notice_hours !== null && $settings->max_advance_days !== null) {
                $conditions[] = 'Puedes reservar con ' . self::plural((int) $settings->min_notice_hours, 'hora', 'horas') . ' de anticipación y hasta ' . self::plural((int) $settings->max_advance_days, 'día', 'días') . ' hacia adelante.';
            }
            if ($settings->allow_patient_cancellation && $settings->cancellation_notice_hours !== null) {
                $conditions[] = 'Puedes cancelar hasta ' . self::plural((int) $settings->cancellation_notice_hours, 'hora', 'horas') . ' antes de la cita.';
            }
            if ($settings->allow_patient_rescheduling) {
                $conditions[] = 'Puedes reprogramar tu cita desde la plataforma.';
            }
        }
        $acceptsOnline = (bool) ($settings->accepts_online_payments ?? false);

        // Confianza
        $completed = (int) Cache::remember('clinic.completed.' . $clinic->id, 600, fn () => Appointment::query()->where('clinic_id', $clinic->id)->where('status', 'completed')->count());
        $since = $clinic->created_at ? $clinic->created_at->copy()->locale('es')->translatedFormat('F \d\e Y') : null;

        $ratingCount = (int) ($reviewSummary['count'] ?? 0);
        $ratingAvg   = (float) ($reviewSummary['average'] ?? 0);

        $data = [
            'preview'       => $preview,
            'name'          => $name,
            'photoUrl'      => $photoUrl,
            'bio'           => $bio,
            'bioShort'      => mb_strlen($bio) > 520 ? rtrim(Str::limit($bio, 440, '')) . '…' : null,
            'years'         => $years,
            'languages'     => $languages,
            'reps'          => trim((string) $clinic->reps_code),
            'nit'           => trim((string) $clinic->nit),
            'since'         => $since,
            'completed'     => $completed >= PublicProfileData::MIN_COMPLETED_TO_SHOW ? $completed : null,
            'team'          => $team,
            'teamCount'     => $teamCount,
            'specialtyChips' => $specialtyChips,
            'canBook'       => $canBookAny,
            'fromPrice'     => $fromPrice,
            'fromPriceText' => $fromPrice ? PublicProfileData::money($fromPrice) : null,
            'offers'        => $offers,
            'offersTotal'   => $offersTotal,
            'hasVirtual'    => $hasVirtual,
            'hasPhysical'   => $hasPhysical,
            'acceptsOnline' => $acceptsOnline,
            'locations'     => $locations,
            'physicalCount' => $physicalCount,
            'insurances'    => $insurances,
            'social'        => $social,
            'conditions'    => $conditions,
            'ratingCount'   => $ratingCount,
            'ratingAvg'     => $ratingAvg,
            'profileUrl'    => route('partner.profile.show', ['slug' => $clinic->slug]),
        ];

        $data['faqs']      = self::faqs($data);
        $data['jsonLd']    = self::jsonLd($data);
        $data['metaTitle'] = $name . ' · ' . ($teamCount > 0 ? $teamCount . ' ' . ($teamCount === 1 ? 'especialista' : 'especialistas') : 'Clínica') . ' | Agenda en OpenDoctor';
        $data['metaDescription'] = self::metaDescription($data);

        return $data;
    }

    // ------------------------------------------------------------------ utilidades

    private static function plural(int $n, string $one, string $many): string
    {
        return $n . ' ' . ($n === 1 ? $one : $many);
    }

    /** Por día de la semana: la hora más temprana de entrada y la más tarde de salida entre los médicos del equipo. */
    private static function envelope(Collection $rows): array
    {
        $byDay = [];
        foreach ($rows as $s) {
            $d  = (int) $s->day === 7 ? 0 : (int) $s->day;
            $st = substr((string) $s->start_time, 0, 5);
            $en = substr((string) $s->end_time, 0, 5);
            if (! isset($byDay[$d])) {
                $byDay[$d] = [$st, $en];
                continue;
            }
            if ($st < $byDay[$d][0]) {
                $byDay[$d][0] = $st;
            }
            if ($en > $byDay[$d][1]) {
                $byDay[$d][1] = $en;
            }
        }

        $out = [];
        foreach ($byDay as $d => [$st, $en]) {
            $out[] = (object) ['day' => $d, 'start_time' => $st, 'end_time' => $en];
        }

        return $out;
    }

    /** Próximo turno de un médico en ESTA clínica (mismo motor que el calendario de reserva). */
    private static function nextTurn(AvailabilityResolver $resolver, int $doctorId, int $clinicId): array
    {
        $none = ['available' => false, 'label' => 'Sin turnos en los próximos 14 días'];

        try {
            $now   = Carbon::now(\App\Support\Tz::business()); // latam-fase3a
            $query = new AvailabilityQuery([$doctorId], $clinicId);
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
            Log::warning('Ficha de clínica: no se pudo calcular el próximo turno', ['doctor_id' => $doctorId, 'clinic_id' => $clinicId, 'error' => $e->getMessage()]);
        }

        return $none;
    }

    /** Preguntas frecuentes armadas SOLO con datos reales. */
    private static function faqs(array $d): array
    {
        $faqs = [];
        $who  = $d['name'];

        if ($d['teamCount'] > 0 && $d['specialtyChips']) {
            $faqs[] = ['q' => "¿Qué especialidades hay en {$who}?", 'a' => implode(', ', $d['specialtyChips']) . '.'];
        }

        if ($d['offers']) {
            $lines = array_map(
                fn ($o) => $o['service'] . ': ' . $o['priceText'] . ($o['duration'] ? ' (' . $o['duration'] . ' min)' : ''),
                array_slice($d['offers'], 0, 6)
            );
            $faqs[] = ['q' => "¿Cuánto cuesta una consulta en {$who}?", 'a' => implode('. ', $lines) . '. El valor exacto depende del servicio y la sede que elijas al reservar.'];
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

        $physical = array_values(array_filter($d['locations'], fn ($l) => $l['type'] === 'physical'));
        if ($physical) {
            $places = array_map(fn ($l) => $l['name'] . ($l['address'] !== '' ? ' (' . $l['address'] . ($l['city'] ? ', ' . $l['city'] : '') . ')' : ''), $physical);
            $faqs[] = ['q' => "¿Dónde queda {$who}?", 'a' => implode('; ', $places) . '.'];
        }

        $sched = [];
        foreach ($physical as $loc) {
            foreach ($loc['schedule'] as $l) {
                $sched[] = $loc['name'] . ': ' . $l['days'] . ' ' . $l['hours'];
            }
        }
        if ($sched) {
            $faqs[] = ['q' => "¿Cuál es el horario de atención de {$who}?", 'a' => implode('; ', $sched) . '. La disponibilidad exacta de cada especialista se ve en su calendario de reserva.'];
        }

        if ($d['canBook']) {
            $faqs[] = ['q' => '¿Cómo agendo una cita?', 'a' => 'Elige un especialista del equipo y pulsa «Agendar cita». Selecciona sede, servicio, fecha y hora. Recibirás la confirmación por correo y recordatorios por correo y SMS.'];
        }

        $cancel = array_values(array_filter($d['conditions'], fn ($c) => str_contains($c, 'cancelar') || str_contains($c, 'reprogramar')));
        if ($cancel) {
            $faqs[] = ['q' => '¿Puedo cancelar o reprogramar mi cita?', 'a' => implode(' ', $cancel)];
        }

        if ($d['insurances']) {
            $faqs[] = ['q' => '¿Con qué seguros o EPS trabaja?', 'a' => 'Según lo declarado por la clínica: ' . implode(', ', $d['insurances']) . '. Confirma la cobertura de tu plan antes de reservar.'];
        }

        return $faqs;
    }

    private static function metaDescription(array $d): string
    {
        $parts = ["Agenda tu cita en {$d['name']}."];
        if ($d['teamCount'] > 0) {
            $parts[] = $d['teamCount'] . ' ' . ($d['teamCount'] === 1 ? 'especialista' : 'especialistas') . '.';
        }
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

    /** Datos estructurados de Google: MedicalClinic (+ FAQPage). Devuelve HTML de <script>. */
    private static function jsonLd(array $d): string
    {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;

        $clinic = [
            '@context'    => 'https://schema.org',
            '@type'       => 'MedicalClinic',
            'name'        => $d['name'],
            'url'         => $d['profileUrl'],
            'description' => Str::limit(strip_tags($d['bio'] ?: ($d['name'] . ', clínica con atención en línea y presencial.')), 300),
        ];
        if ($d['photoUrl']) {
            $clinic['image'] = $d['photoUrl'];
        }
        if ($d['ratingCount'] > 0) {
            $clinic['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => $d['ratingAvg'],
                'reviewCount' => $d['ratingCount'],
                'bestRating'  => 5,
            ];
        }
        if ($d['social']) {
            $clinic['sameAs'] = array_column($d['social'], 'url');
        }
        $physical = collect($d['locations'])->firstWhere('type', 'physical');
        if ($physical && $physical['address'] !== '') {
            $clinic['address'] = array_filter([
                '@type'           => 'PostalAddress',
                'streetAddress'   => $physical['address'],
                'addressLocality' => $physical['city'],
                'addressCountry'  => 'CO',
            ]);
        }

        $html = '<script type="application/ld+json">' . json_encode($clinic, $flags) . '</script>';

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
}
