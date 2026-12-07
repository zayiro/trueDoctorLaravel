<?php

namespace App\Services\Admin;

use App\Enums\AppointmentStatus;
use App\Models\Clinic;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\Payments\AppointmentCheckout;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Actividad de cada médico y de cada clínica para el administrador: citas por estado, reagendadas,
 * publicaciones, galería (fotos y videos) y última modificación del perfil.
 *
 * ÚNICA fuente de estos números: la pantalla del admin solo la consume. Solo lee; no modifica nada.
 *
 * - Citas: por su estado actual (las eliminadas con SoftDeletes no cuentan). El rango de fechas filtra por la fecha de la cita.
 * - Virtuales y presenciales: con Appointment::isVirtual() (la única definición). De las presenciales confirmadas o completadas se separa
 *   cuántas se pagaron en línea (AppointmentCheckout::isPaidOnline, la misma regla del escriba) y cuántas no: «sin pago en línea» no significa
 *   que no se pagó, pues pudo pagarse en la sede y la plataforma no lo sabe.
 * - Dinero (vista «money»): de `doctor_payouts`, que ya guarda la liquidación de cada cita pagada en línea. «Ganado» = lo que le corresponde al
 *   beneficiario (amount_to_pay: pagado + pendiente). «Comisión neta» = platform_commission − wompi_fee, la misma fórmula del Dashboard
 *   («Resultado de la plataforma»); es negativa cuando las promociones superan lo cobrado. El beneficiario es la clínica si la cita fue de clínica.
 *   Un reembolso borra la liquidación pendiente, así que no cuenta. Solo se suma la moneda base; el rango de fechas filtra por la fecha de la cita.
 * - Cuenta (vista «account»): plan, vencimiento (último pago de suscripción aprobado), publicaciones, galería, uso del escriba y perfil.
 * - Reagendadas: veces que se reagendó (evento «rescheduled»), quien lo haya hecho: paciente, médico, clínica o admin.
 * - Publicaciones y galería no dependen del rango de fechas. De la galería cuentan solo los archivos activos del perfil
 *   (los de las publicaciones viven en la misma tabla y no se mezclan).
 */
class PartnerActivityReport
{
    public const PER_PAGE = 25;

    /** Moneda en la que se suma el dinero (las liquidaciones en otra moneda se avisan aparte). */
    public const BASE_CURRENCY = 'COP';

    public const SECTIONS = ['appointments', 'money', 'account'];

    private const STATUS_LABELS = [
        'pending'   => 'Pendientes',
        'confirmed' => 'Confirmadas',
        'completed' => 'Completadas',
        'cancelled' => 'Canceladas',
        'expired'   => 'Expiradas',
        'no_show'   => 'No asistió',
    ];

    private const PUBLICATION_STATUSES = ['approved', 'pending', 'rejected', 'hidden'];

    /** Estados de cita (valor => título de columna), en el orden del enum. */
    public function statusColumns(): array
    {
        $out = [];
        foreach (AppointmentStatus::cases() as $case) {
            $out[$case->value] = self::STATUS_LABELS[$case->value] ?? $case->text();
        }

        return $out;
    }

    /** Columnas por las que se puede ordenar en cada vista. */
    public function sortKeys(string $section = 'appointments'): array
    {
        return match ($section) {
            'money'   => ['name', 'earned', 'paid', 'pending', 'commission', 'last_charge', 'last_payout'],
            'account' => ['name', 'plan', 'expires', 'publications', 'photos', 'videos', 'doctors', 'scribe_runs', 'scribe_usd', 'updated'],
            default   => array_merge(['name', 'total', 'virtual', 'presential', 'rescheduled'], array_keys($this->statusColumns())),
        };
    }

    /** Limpia lo que llega del formulario: nunca confía en la entrada. */
    public function filters(array $in): array
    {
        $date = function ($v): ?string {
            $v = is_string($v) ? trim($v) : '';
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)) {
                return null;
            }

            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $v : null;
        };

        $from = $date($in['from'] ?? null);
        $to = $date($in['to'] ?? null);
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        $section = in_array($in['section'] ?? '', self::SECTIONS, true) ? $in['section'] : 'appointments';
        $sort = (string) ($in['sort'] ?? '');

        return [
            'q'    => trim(mb_substr((string) ($in['q'] ?? ''), 0, 100)),
            'from' => $from,
            'to'   => $to,
            'section' => $section,
            'sort' => in_array($sort, $this->sortKeys($section), true) ? $sort : 'name',
            'dir'  => (($in['dir'] ?? 'asc') === 'desc') ? 'desc' : 'asc',
        ];
    }

    /** Una página de filas más los totales de todo el filtro. */
    public function report(string $kind, array $filters, int $page, string $path, array $query = []): array
    {
        $rows = $this->rows($kind, $filters);
        $page = max(1, $page);

        $totals = $this->totals($rows);
        $totals['other_currency'] = $filters['section'] === 'money' ? $this->otherCurrencyPayouts($kind) : 0;

        return [
            'rows'   => new LengthAwarePaginator(
                $rows->forPage($page, self::PER_PAGE)->values(),
                $rows->count(),
                self::PER_PAGE,
                $page,
                ['path' => $path, 'query' => $query]
            ),
            'totals' => $totals,
        ];
    }

    /** Todas las filas del filtro, ya ordenadas. $kind: 'doctors' o 'clinics'. */
    public function rows(string $kind, array $filters): Collection
    {
        $filters = $this->filters($filters);
        $isDoctors = $kind !== 'clinics';
        $col = $isDoctors ? 'doctor_id' : 'clinic_id';

        $sec = $filters['section'];
        $ownerType = $isDoctors ? Doctor::class : Clinic::class;

        // Solo se calcula lo que la vista pide: la de citas recorre las citas; las otras no.
        $byStatus = $resched = $modalities = $inClinic = $money = $media = $publications = $linkedDoctors = $scribe = $expires = [];
        if ($sec === 'appointments') {
            $byStatus = $this->countsByStatus($col, $filters);
            $resched = $this->rescheduled($col, $filters);
            $modalities = $this->modalities($col, $filters);
            $inClinic = $isDoctors ? $this->doctorsAppointmentsInClinic($filters) : [];
        } elseif ($sec === 'money') {
            $money = $this->money($ownerType, $filters);
        } else {
            $media = $this->media($ownerType);
            $publications = $isDoctors ? $this->publications() : [];
            $linkedDoctors = $isDoctors ? [] : $this->linkedDoctors();
            $scribe = $this->scribe($isDoctors, $filters);
            $expires = $this->planExpiries();
        }
        $plans = $sec === 'account' ? DB::table('plans')->get(['id', 'name', 'price'])->keyBy('id') : collect();

        $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
        $owners = ($isDoctors ? Doctor::query() : Clinic::query())
            ->with(['user:id,name,email', 'settings'])
            ->when($filters['q'] !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like)))
            ->get();

        $statusKeys = array_keys($this->statusColumns());

        $rows = $owners->map(function ($o) use ($isDoctors, $byStatus, $resched, $modalities, $inClinic, $money, $media, $publications, $linkedDoctors, $scribe, $expires, $plans, $statusKeys) {
            $mine = $byStatus[$o->id] ?? [];
            $appointments = [];
            foreach ($statusKeys as $s) {
                $appointments[$s] = (int) ($mine[$s] ?? 0);
            }
            $appointments['total'] = (int) array_sum($mine); // incluye cualquier estado que no esté en el enum

            $pub = array_fill_keys(self::PUBLICATION_STATUSES, 0);
            foreach ($publications[$o->id] ?? [] as $status => $n) {
                if (array_key_exists($status, $pub)) {
                    $pub[$status] = (int) $n;
                }
            }
            $pub['total'] = (int) array_sum($publications[$o->id] ?? []);

            $plan = $plans->get($o->settings?->plan_id);
            $price = $plan ? (float) $plan->price : 0.0;
            $end = $expires[$o->user_id] ?? null;

            return [
                'id'           => (int) $o->id,
                'name'         => $o->user?->name ?: (($isDoctors ? 'Médico #' : 'Clínica #') . $o->id),
                'email'        => $o->user?->email,
                'active'       => (bool) $o->active,
                'appointments' => $appointments,
                'in_clinic'    => (int) ($inClinic[$o->id] ?? 0),
                'rescheduled'  => (int) ($resched[$o->id] ?? 0),
                'modality'     => $modalities[$o->id] ?? $this->emptyModality(),
                'money'        => $money[$o->id] ?? $this->emptyMoney(),
                'plan'         => ['name' => $plan?->name, 'price' => $price, 'expires_at' => ($price > 0 && $end) ? \Illuminate\Support\Carbon::parse($end) : null],
                'scribe'       => $scribe[$o->id] ?? ['runs' => 0, 'minutes' => 0.0, 'usd' => 0.0],
                'publications' => $pub,
                'doctors'      => (int) ($linkedDoctors[$o->id] ?? 0),
                'photos'       => (int) ($media[$o->id]['photos'] ?? 0),
                'videos'       => (int) ($media[$o->id]['videos'] ?? 0),
                'updated_at'   => $o->updated_at,
            ];
        });

        return $this->sorted($rows, $filters['sort'], $filters['dir']);
    }

    /** Suma de todo el filtro (no solo de la página). */
    public function totals(Collection $rows): array
    {
        $t = ['earned' => 0.0, 'paid' => 0.0, 'pending' => 0.0, 'commission' => 0.0, 'scribe_runs' => 0, 'scribe_minutes' => 0.0, 'scribe_usd' => 0.0, 'paid_plans' => 0, 'total' => 0, 'virtual' => 0, 'presential' => 0, 'presential_online' => 0, 'presential_other' => 0, 'rescheduled' => 0, 'publications' => 0, 'photos' => 0, 'videos' => 0, 'owners' => $rows->count()];
        foreach (array_keys($this->statusColumns()) as $s) {
            $t[$s] = 0;
        }
        foreach ($rows as $r) {
            $t['total'] += $r['appointments']['total'];
            $t['rescheduled'] += $r['rescheduled'];
            foreach (['earned', 'paid', 'pending', 'commission'] as $m) {
                $t[$m] += $r['money'][$m];
            }
            $t['scribe_runs'] += $r['scribe']['runs'];
            $t['scribe_minutes'] += $r['scribe']['minutes'];
            $t['scribe_usd'] += $r['scribe']['usd'];
            $t['paid_plans'] += $r['plan']['price'] > 0 ? 1 : 0;
            foreach (['virtual', 'presential', 'presential_online', 'presential_other'] as $m) {
                $t[$m] += $r['modality'][$m];
            }
            $t['publications'] += $r['publications']['total'];
            $t['photos'] += $r['photos'];
            $t['videos'] += $r['videos'];
            foreach (array_keys($this->statusColumns()) as $s) {
                $t[$s] += $r['appointments'][$s];
            }
        }

        return $t;
    }

    // ------------------------------------------------------------------ consultas

    /** Citas vigentes (sin eliminar) dentro del rango de fechas. */
    private function appointments(array $f)
    {
        return DB::table('appointments as a')
            ->whereNull('a.deleted_at')
            ->when($f['from'], fn ($q, $d) => $q->whereDate('a.date', '>=', $d))
            ->when($f['to'], fn ($q, $d) => $q->whereDate('a.date', '<=', $d));
    }

    /** [id del dueño => [estado => cantidad]]. $col solo puede ser 'doctor_id' o 'clinic_id'. */
    private function countsByStatus(string $col, array $f): array
    {
        $col = $col === 'clinic_id' ? 'clinic_id' : 'doctor_id';
        $out = [];
        $rows = $this->appointments($f)->whereNotNull("a.$col")
            ->selectRaw("a.$col as owner, a.status as st, count(*) as n")->groupBy("a.$col", 'a.status')->get();
        foreach ($rows as $r) {
            $out[(int) $r->owner][(string) $r->st] = (int) $r->n;
        }

        return $out;
    }

    /** [id del dueño => veces que se reagendó]. */
    private function rescheduled(string $col, array $f): array
    {
        $col = $col === 'clinic_id' ? 'clinic_id' : 'doctor_id';
        $out = [];
        $rows = $this->appointments($f)->join('appointment_events as e', 'e.appointment_id', '=', 'a.id')
            ->where('e.event_type', 'rescheduled')->whereNotNull("a.$col")
            ->selectRaw("a.$col as owner, count(*) as n")->groupBy("a.$col")->get();
        foreach ($rows as $r) {
            $out[(int) $r->owner] = (int) $r->n;
        }

        return $out;
    }

    private function emptyMoney(): array
    {
        return ['earned' => 0.0, 'paid' => 0.0, 'pending' => 0.0, 'commission' => 0.0, 'payouts' => 0, 'last_charge' => null, 'last_payout' => null];
    }

    /**
     * Dinero por beneficiario (médico o clínica), desde sus liquidaciones. $ownerType: Doctor::class o Clinic::class.
     * Las sumas respetan el rango de fechas (por la fecha de la cita); «último cobro» y «última liquidación» son siempre las más recientes.
     */
    private function money(string $ownerType, array $f): array
    {
        $out = [];
        $q = DB::table('doctor_payouts as dp')->where('dp.payable_type', $ownerType)
            ->where(fn ($w) => $w->where('dp.currency', self::BASE_CURRENCY)->orWhereNull('dp.currency'));
        if ($f['from'] || $f['to']) {
            $q->join('appointments as a', 'a.id', '=', 'dp.appointment_id')
                ->when($f['from'], fn ($x, $d) => $x->whereDate('a.date', '>=', $d))
                ->when($f['to'], fn ($x, $d) => $x->whereDate('a.date', '<=', $d));
        }
        $rows = $q->selectRaw("dp.payable_id as owner, count(*) as n, coalesce(sum(dp.amount_to_pay), 0) as earned,
                coalesce(sum(case when dp.status = 'paid' then dp.amount_to_pay else 0 end), 0) as paid,
                coalesce(sum(case when dp.status = 'pending' then dp.amount_to_pay else 0 end), 0) as pending,
                coalesce(sum(dp.platform_commission), 0) - coalesce(sum(dp.wompi_fee), 0) as commission")
            ->groupBy('dp.payable_id')->get();
        foreach ($rows as $r) {
            $out[(int) $r->owner] = $this->emptyMoney();
            $out[(int) $r->owner]['payouts'] = (int) $r->n;
            foreach (['earned', 'paid', 'pending', 'commission'] as $k) {
                $out[(int) $r->owner][$k] = (float) $r->$k;
            }
        }

        $lastPayout = DB::table('doctor_payouts as dp')->where('dp.payable_type', $ownerType)->where('dp.status', 'paid')
            ->selectRaw('dp.payable_id as owner, max(dp.paid_at) as last_at')->groupBy('dp.payable_id')->get();
        foreach ($lastPayout as $r) {
            $out[(int) $r->owner] ??= $this->emptyMoney();
            $out[(int) $r->owner]['last_payout'] = $r->last_at ? \Illuminate\Support\Carbon::parse($r->last_at) : null;
        }

        // Último cobro real a un paciente: pago en línea aprobado (los «sin cobro» por código del 100 % no son un cobro).
        $lastCharge = DB::table('doctor_payouts as dp')->join('payments as p', 'p.id', '=', 'dp.payment_id')
            ->where('dp.payable_type', $ownerType)->where('p.method', 'online')->where('p.status', 'approved')
            ->selectRaw('dp.payable_id as owner, max(p.approved_at) as last_at')->groupBy('dp.payable_id')->get();
        foreach ($lastCharge as $r) {
            $out[(int) $r->owner] ??= $this->emptyMoney();
            $out[(int) $r->owner]['last_charge'] = $r->last_at ? \Illuminate\Support\Carbon::parse($r->last_at) : null;
        }

        return $out;
    }

    /** Liquidaciones en otra moneda (no se suman aquí). */
    private function otherCurrencyPayouts(string $kind): int
    {
        return (int) DB::table('doctor_payouts')->where('payable_type', $kind === 'clinics' ? Clinic::class : Doctor::class)
            ->whereNotNull('currency')->where('currency', '!=', self::BASE_CURRENCY)->count();
    }

    /** [id del usuario => fecha de fin de su último pago de suscripción aprobado]. subscriptions.doctor_id guarda el id del USUARIO. */
    private function planExpiries(): array
    {
        return DB::table('subscriptions')->where('status', 'approved')
            ->selectRaw('doctor_id as uid, max(ends_at) as ends')->groupBy('doctor_id')->pluck('ends', 'uid')->all();
    }

    /** [id del dueño => ['runs', 'minutes', 'usd']] del registro de uso del escriba. Médicos por quien lo usó; clínicas por la cuenta que lo paga. */
    private function scribe(bool $isDoctors, array $f): array
    {
        $col = $isDoctors ? 'r.doctor_id' : 'r.account_id';
        $q = DB::table('ai_scribe_runs as r')->whereNotNull($col);
        if (!$isDoctors) {
            $q->where('r.account_type', 'clinic');
        }
        if ($f['from'] || $f['to']) {
            $q->join('appointments as a', 'a.id', '=', 'r.appointment_id')
                ->when($f['from'], fn ($x, $d) => $x->whereDate('a.date', '>=', $d))
                ->when($f['to'], fn ($x, $d) => $x->whereDate('a.date', '<=', $d));
        }
        $out = [];
        foreach ($q->selectRaw("$col as owner, count(*) as runs, coalesce(sum(r.audio_seconds), 0) as seconds, coalesce(sum(r.cost_total_usd), 0) as usd")->groupBy($col)->get() as $r) {
            $out[(int) $r->owner] = ['runs' => (int) $r->runs, 'minutes' => round((float) $r->seconds / 60, 1), 'usd' => (float) $r->usd];
        }

        return $out;
    }

    private function emptyModality(): array
    {
        return ['virtual' => 0, 'presential' => 0, 'presential_online' => 0, 'presential_other' => 0];
    }

    /**
     * [id del dueño => ['virtual', 'presential', 'presential_online', 'presential_other']].
     * Se calcula con las mismas funciones del modelo (no con SQL aparte) para tener una sola definición de «virtual» y de «pagada en línea».
     * El desglose por pago solo cuenta presenciales confirmadas o completadas.
     */
    private function modalities(string $col, array $f): array
    {
        $col = $col === 'clinic_id' ? 'clinic_id' : 'doctor_id';
        $real = [AppointmentStatus::CONFIRMED->value, AppointmentStatus::COMPLETED->value];
        $out = [];

        Appointment::query()->with(['service', 'address'])->whereNotNull($col)
            ->when($f['from'], fn ($q, $d) => $q->whereDate('date', '>=', $d))
            ->when($f['to'], fn ($q, $d) => $q->whereDate('date', '<=', $d))
            ->chunkById(500, function ($chunk) use (&$out, $col, $real) {
                foreach ($chunk as $a) {
                    $owner = (int) $a->{$col};
                    $out[$owner] ??= $this->emptyModality();

                    if ($a->isVirtual()) {
                        $out[$owner]['virtual']++;
                        continue;
                    }

                    $out[$owner]['presential']++;
                    $status = $a->status instanceof \BackedEnum ? $a->status->value : (string) $a->status;
                    if (in_array($status, $real, true)) {
                        $out[$owner][AppointmentCheckout::isPaidOnline($a) ? 'presential_online' : 'presential_other']++;
                    }
                }
            });

        return $out;
    }

    /** De las citas de cada médico, cuántas son de una clínica. */
    private function doctorsAppointmentsInClinic(array $f): array
    {
        $out = [];
        $rows = $this->appointments($f)->whereNotNull('a.doctor_id')->whereNotNull('a.clinic_id')
            ->selectRaw('a.doctor_id as owner, count(*) as n')->groupBy('a.doctor_id')->get();
        foreach ($rows as $r) {
            $out[(int) $r->owner] = (int) $r->n;
        }

        return $out;
    }

    /** [id del médico => [estado => cantidad]]. */
    private function publications(): array
    {
        $out = [];
        foreach (DB::table('publications')->selectRaw('doctor_id as owner, status as st, count(*) as n')->groupBy('doctor_id', 'status')->get() as $r) {
            $out[(int) $r->owner][(string) $r->st] = (int) $r->n;
        }

        return $out;
    }

    /** [id => ['photos' => n, 'videos' => n]] de la galería del perfil (solo archivos activos; no los de las publicaciones). */
    private function media(string $ownerType): array
    {
        $out = [];
        $rows = DB::table('gallery_images')->where('galleryable_type', $ownerType)->where('active', 1)
            ->selectRaw("galleryable_id as owner, case when type = 'video' then 'videos' else 'photos' end as kind, count(*) as n")
            ->groupBy('galleryable_id', 'kind')->get();
        foreach ($rows as $r) {
            $out[(int) $r->owner][(string) $r->kind] = (int) $r->n;
        }

        return $out;
    }

    /** [id de la clínica => médicos vinculados y aprobados]. */
    private function linkedDoctors(): array
    {
        $out = [];
        foreach (DB::table('clinic_doctor')->where('status', 'approved')->selectRaw('clinic_id as owner, count(*) as n')->groupBy('clinic_id')->get() as $r) {
            $out[(int) $r->owner] = (int) $r->n;
        }

        return $out;
    }

    // ------------------------------------------------------------------ orden

    private function sorted(Collection $rows, string $key, string $dir): Collection
    {
        $mult = $dir === 'desc' ? -1 : 1;

        return $rows->sort(function (array $a, array $b) use ($key, $mult) {
            $c = $this->sortValue($a, $key) <=> $this->sortValue($b, $key);

            return $c !== 0 ? $c * $mult : (mb_strtolower($a['name']) <=> mb_strtolower($b['name']));
        })->values();
    }

    private function sortValue(array $r, string $key): int|string
    {
        return match (true) {
            $key === 'name'         => mb_strtolower($r['name']),
            $key === 'total'        => $r['appointments']['total'],
            $key === 'rescheduled'  => $r['rescheduled'],
            $key === 'virtual'      => $r['modality']['virtual'],
            $key === 'presential'   => $r['modality']['presential'],
            $key === 'publications' => $r['publications']['total'],
            $key === 'photos'       => $r['photos'],
            $key === 'videos'       => $r['videos'],
            $key === 'doctors'      => $r['doctors'],
            in_array($key, ['earned', 'paid', 'pending', 'commission'], true) => (int) round($r['money'][$key] * 100),
            $key === 'last_charge'  => $r['money']['last_charge'] ? $r['money']['last_charge']->getTimestamp() : 0,
            $key === 'last_payout'  => $r['money']['last_payout'] ? $r['money']['last_payout']->getTimestamp() : 0,
            $key === 'plan'         => mb_strtolower((string) $r['plan']['name']),
            $key === 'expires'      => $r['plan']['expires_at'] ? $r['plan']['expires_at']->getTimestamp() : 0,
            $key === 'scribe_runs'  => $r['scribe']['runs'],
            $key === 'scribe_usd'   => (int) round($r['scribe']['usd'] * 1000000),
            $key === 'updated'      => $r['updated_at'] ? $r['updated_at']->getTimestamp() : 0,
            default                 => (int) ($r['appointments'][$key] ?? 0),
        };
    }
}
