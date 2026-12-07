<?php

namespace App\Services\Plans;

use App\Models\Doctor;
use App\Models\DoctorSetting;
use App\Models\Plan;
use App\Models\PlanEvent;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Reglas de planes de suscripción (médicos y clínicas). Un único lugar para decidir:
 *  - qué cambios de plan se permiten (subir sí, con descuento del tiempo no usado; bajar solo cuando termina el tiempo pagado),
 *  - cuándo se puede renovar (últimos 7 días, sumando desde el vencimiento),
 *  - cómo se activa un pago aprobado y cómo se baja un plan vencido.
 *
 * Plan vigente = suscripción aprobada con ends_at futuro. Un plan de pago sin ninguna suscripción
 * aprobada en su historial es un plan asignado por OpenDoctor (cortesía) y no vence.
 */
final class PlanRules
{
    public const RENEW_WINDOW_DAYS = 7;
    public const PERIOD_DAYS = 30;
    /** Lo mínimo que se le manda cobrar a la pasarela después de descontar el saldo (en centavos: $1.000 COP). */
    public const MIN_CHARGE_CENTS = 100000;
    /** Días que el médico conserva su plan después del vencimiento antes de bajar al gratuito (config plans.grace_days). */
    public const GRACE_DAYS = 5;
    /** Estado del vínculo clínica-especialista cuando el plan de la clínica ya no alcanza (vuelve a approved al renovar). */
    public const CLINIC_SUSPENDED = 'plan_suspended';

    public function graceDays(): int
    {
        return max(0, (int) config('plans.grace_days', self::GRACE_DAYS));
    }

    /** Planes de 6 meses o más se pueden renovar con más anticipación (config plans.renew_window_days); los cortos, 7 días. */
    public function renewWindowDays(?Plan $plan): int
    {
        return ($plan && $plan->durationDays() >= 180)
            ? max(1, (int) config('plans.renew_window_days', 30))
            : self::RENEW_WINDOW_DAYS;
    }

    /** Última suscripción aprobada del usuario (la de vencimiento más lejano). */
    public function lastApproved(int $userId): ?Subscription
    {
        return Subscription::where('doctor_id', $userId)->where('status', 'approved')->orderByDesc('ends_at')->first();
    }

    public function doctorOf(User $user): ?Doctor
    {
        return Doctor::where('user_id', $user->id)->first();
    }

    public function currentPlan(?Doctor $doctor): ?Plan
    {
        return $doctor?->settings?->plan;
    }

    public function activeSubscription(int $userId, ?int $exceptId = null): ?Subscription
    {
        return Subscription::where('doctor_id', $userId)
            ->where('status', 'approved')
            ->where('ends_at', '>', now())
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->orderByDesc('ends_at')
            ->first();
    }

    public function hasPaidHistory(int $userId): bool
    {
        return Subscription::where('doctor_id', $userId)->where('status', 'approved')->exists();
    }

    private function fmt($date): string
    {
        return $date->copy()->timezone('America/Bogota')->format('d/m/Y');
    }

    /** A dónde mandar al usuario cuando un cambio de plan se rechaza. */
    public function homeFor(?User $user): string
    {
        return ($user && $user->role === 'doctor') ? url('/partner/profile') : route('plans.index');
    }

    /**
     * Qué puede hacer un usuario (médico o clínica) con un plan. Una sola regla para los dos:
     *  - subir de plan: siempre, y se le descuenta el tiempo pagado y no usado (ver quote());
     *  - bajar de plan: solo cuando termina el tiempo pagado;
     *  - renovar el mismo plan: dentro de la ventana de renovación, sumando desde el vencimiento;
     *  - nunca se paga dos veces un plan vigente.
     *
     * `until` solo viene cuando se rechaza una bajada: la fecha desde la que se podrá cambiar.
     *
     * @return array{ok:bool, code:string, kind:?string, message:string, until:?\Carbon\CarbonInterface}
     */
    public function evaluate(User $user, Plan $target): array
    {
        $ok = fn (string $kind) => ['ok' => true, 'code' => 'ok', 'kind' => $kind, 'message' => '', 'until' => null];
        $no = fn (string $code, string $msg, $until = null) => ['ok' => false, 'code' => $code, 'kind' => null, 'message' => $msg, 'until' => $until];

        if (!$target->active) {
            return $no('inactive', 'Este plan ya no está disponible.');
        }
        if ($target->applicable_role && $target->applicable_role !== $user->role) {
            return $no('role', 'Este plan no corresponde a tu tipo de cuenta.');
        }

        $isClinic = $user->role !== 'doctor';
        $current = $this->ownerPlan($user);
        $currentPrice = (float) ($current->price ?? 0);
        $targetPrice = (float) $target->price;
        $sub = $this->activeSubscription($user->id);

        if ($current && $current->id === $target->id) {
            if ($targetPrice <= 0) {
                return $no('same_free', "Ya estás en el {$target->name}.");
            }
            if (!$sub) {
                if (!$this->hasPaidHistory($user->id)) {
                    return $no('manual_same', "Tu {$target->name} fue asignado por OpenDoctor y no requiere pago.");
                }

                return $ok('renew'); // venció y todavía no se ha bajado
            }
            $opens = $sub->ends_at->copy()->subDays($this->renewWindowDays($target));
            if (now()->lt($opens)) {
                return $no('same_active', "Tu {$target->name} está vigente hasta el {$this->fmt($sub->ends_at)}. Podrás renovarlo a partir del {$this->fmt($opens)}.");
            }

            return $ok('renew');
        }

        if ($targetPrice > $currentPrice) {
            return $ok('upgrade');
        }

        // Bajar de plan: solo cuando termina el tiempo pagado (médicos y clínicas por igual).
        if ($sub && $currentPrice > 0) {
            $name = $current->name ?? 'plan actual';

            return $no('downgrade_blocked', "Tu {$name} sigue vigente hasta el {$this->fmt($sub->ends_at)}. Cuando termine podrás pasar al {$target->name}.", $sub->ends_at);
        }

        // Las clínicas vuelven al plan gratuito solas al vencer; no se contrata desde aquí.
        if ($isClinic && $targetPrice <= 0) {
            return $no('free_not_payable', 'Este plan no se contrata desde aquí.');
        }

        return $ok($targetPrice <= 0 ? 'downgrade_free' : 'downgrade');
    }

    /** Plan actual del usuario, sea médico o clínica. */
    public function ownerPlan(User $user): ?Plan
    {
        if ($user->role === 'doctor') {
            return $this->currentPlan($this->doctorOf($user));
        }

        $clinicId = $this->clinicIdOf((int) $user->id);

        return $clinicId ? $this->currentClinicPlan($clinicId) : null;
    }

    /** Lo que de verdad se pagó por una suscripción (precio menos descuentos). Sin pago registrado, el monto de la suscripción. */
    private function netPaidCents(Subscription $s): int
    {
        $p = DB::table('payments')
            ->where('payable_type', $s->getMorphClass())->where('payable_id', $s->id)
            ->where('kind', 'subscription')->where('status', 'approved')
            ->orderByDesc('id')->first(['base_amount_in_cents', 'discount_in_cents']);

        if ($p) {
            return max(0, (int) $p->base_amount_in_cents - (int) $p->discount_in_cents);
        }

        return max(0, (int) $s->amount_in_cents);
    }

    /**
     * Saldo a favor por el tiempo pagado y no usado de todos los periodos vigentes del usuario.
     * Días completos hacia abajo: 20 días y 23 horas cuentan como 20.
     *
     * @return array{credit_cents:int, parts:array<int,array{subscription_id:int, plan_id:int, days_left:int, days_total:int, paid_cents:int, credit_cents:int}>}
     */
    public function unusedCredit(int $userId): array
    {
        $now = now();
        $parts = [];
        $sum = 0;

        $subs = Subscription::where('doctor_id', $userId)->where('status', 'approved')->where('ends_at', '>', $now)->orderBy('ends_at')->get();
        foreach ($subs as $s) {
            $paid = $this->netPaidCents($s);
            if ($paid <= 0 || !$s->ends_at) {
                continue;
            }
            $startTs = $s->starts_at ? $s->starts_at->timestamp : $now->timestamp;
            $total = max(1, (int) round(($s->ends_at->timestamp - $startTs) / 86400));
            $fromTs = max($now->timestamp, $startTs); // un periodo que aún no empieza vale completo
            $left = min($total, max(0, (int) floor(($s->ends_at->timestamp - $fromTs) / 86400)));
            $credit = intdiv($paid * $left, $total);
            if ($credit <= 0) {
                continue;
            }
            $parts[] = ['subscription_id' => (int) $s->id, 'plan_id' => (int) $s->plan_id, 'days_left' => $left, 'days_total' => $total, 'paid_cents' => $paid, 'credit_cents' => $credit];
            $sum += $credit;
        }

        return ['credit_cents' => $sum, 'parts' => $parts];
    }

    /**
     * Lo que cuesta pasar a $target ahora mismo. Única fuente para la pantalla de pago y para el cobro.
     * Solo las subidas llevan descuento (el saldo del plan de pago que tiene); nunca se cobra menos de MIN_CHARGE_CENTS.
     *
     * @return array{kind:?string, price_cents:int, credit_cents:int, total_cents:int, parts:array, from_plan:?Plan}
     */
    public function quote(User $user, Plan $target): array
    {
        $price = (int) round(((float) $target->price) * 100);
        $decision = $this->evaluate($user, $target);
        $current = $this->ownerPlan($user);
        $credit = 0;
        $parts = [];

        if ($decision['ok'] && $decision['kind'] === 'upgrade' && $current && (float) $current->price > 0) {
            $u = $this->unusedCredit((int) $user->id);
            $credit = min($u['credit_cents'], max(0, $price - self::MIN_CHARGE_CENTS));
            $parts = $u['parts'];
        }

        return ['kind' => $decision['kind'], 'price_cents' => $price, 'credit_cents' => $credit, 'total_cents' => $price - $credit, 'parts' => $parts, 'from_plan' => $current];
    }

    /** Cómo se pinta la tarjeta de un plan en el perfil: bloqueada (bajar antes de tiempo) con la fecha desde la que se puede, o disponible. */
    public function cardFor(User $user, int $planId): array
    {
        $none = ['locked' => false, 'until' => null, 'until_text' => null, 'message' => null];
        $plan = Plan::find($planId);
        if (!$plan) {
            return $none;
        }

        $d = $this->evaluate($user, $plan);
        if ($d['ok'] || $d['code'] !== 'downgrade_blocked') {
            return $none;
        }

        return ['locked' => true, 'until' => $d['until'], 'until_text' => $d['until'] ? $this->fmt($d['until']) : null, 'message' => $d['message']];
    }

    /** Texto para mostrar en el perfil. */
    public function statusFor(?User $user): ?array
    {
        if (!$user || $user->role !== 'doctor') {
            return null;
        }
        $doctor = $this->doctorOf($user);
        $plan = $this->currentPlan($doctor);
        if (!$plan || (float) $plan->price <= 0) {
            return null;
        }
        $sub = $this->activeSubscription($user->id);
        if ($sub) {
            $days = max(0, (int) ceil(($sub->ends_at->timestamp - now()->timestamp) / 86400));

            return ['state' => 'paid', 'days' => $days, 'text' => "{$plan->name}: vigente hasta el {$this->fmt($sub->ends_at)} (" . ($days === 1 ? 'queda 1 día' : "quedan {$days} días") . ').'];
        }
        if (!$this->hasPaidHistory($user->id)) {
            return ['state' => 'manual', 'days' => null, 'text' => "{$plan->name}: asignado por OpenDoctor, sin fecha de vencimiento."];
        }

        $last = $this->lastApproved($user->id);
        if ($last) {
            $graceEnd = $last->ends_at->copy()->addDays($this->graceDays());
            if (now()->lt($graceEnd)) {
                $left = max(0, (int) ceil(($graceEnd->timestamp - now()->timestamp) / 86400));

                return ['state' => 'grace', 'days' => $left, 'text' => "Tu {$plan->name} venció el {$this->fmt($last->ends_at)}. Tienes hasta el {$this->fmt($graceEnd)} para renovarlo sin perder tus sedes; después pasarás al plan gratuito."];
            }
        }

        return ['state' => 'expired', 'days' => 0, 'text' => "Tu {$plan->name} ya venció; en las próximas horas pasarás al plan gratuito. Renueva para conservarlo."];
    }

    /** Periodo que cubre un pago aprobado: si renueva el mismo plan vigente, suma desde su vencimiento. */
    public function periodFor(Subscription $s): array
    {
        $active = Subscription::where('doctor_id', $s->doctor_id)
            ->where('status', 'approved')
            ->where('plan_id', $s->plan_id)
            ->where('ends_at', '>', now())
            ->where('id', '!=', $s->id)
            ->orderByDesc('ends_at')
            ->first();
        $start = $active ? $active->ends_at->copy() : now();

        $days = max(1, (int) (Plan::where('id', $s->plan_id)->value('duration_days') ?: self::PERIOD_DAYS));

        return [$start, $start->copy()->addDays($days)];
    }

    public function clinicIdOf(int $userId): ?int
    {
        $id = DB::table('clinics')->where('user_id', $userId)->value('id');

        return $id ? (int) $id : null;
    }

    public function currentClinicPlan(int $clinicId): ?Plan
    {
        $planId = DB::table('clinic_settings')->where('clinic_id', $clinicId)->value('plan_id');

        return $planId ? Plan::find($planId) : null;
    }

    /**
     * Pasa la clínica al plan gratuito. No se borra nada: se desactivan las sedes físicas y se pausan los
     * especialistas que superan el límite del plan (los más recientes). La sede virtual no cuenta.
     *
     * @return array{addresses_off:int, doctors_off:int}
     */
    public function downgradeClinicToFree(int $clinicId, int $userId, Plan $free, string $reason, string $type = 'downgraded'): array
    {
        $fromPlanId = DB::table('clinic_settings')->where('clinic_id', $clinicId)->value('plan_id');

        $summary = DB::transaction(function () use ($clinicId, $free) {
            DB::table('clinic_settings')->where('clinic_id', $clinicId)->update(['plan_id' => $free->id, 'updated_at' => now()]);

            $addressIds = DB::table('addresses')->where('clinic_id', $clinicId)->whereNull('doctor_id')->where('type', 'physical')
                ->whereNull('deleted_at')->where('status', 1)->orderBy('created_at')->orderBy('id')->pluck('id');
            $addressesOff = $addressIds->slice(max(0, (int) $free->max_addresses))->values();
            if ($addressesOff->isNotEmpty()) {
                DB::table('addresses')->whereIn('id', $addressesOff->all())->update(['status' => 0, 'updated_at' => now()]);
            }

            $linkIds = DB::table('clinic_doctor')->where('clinic_id', $clinicId)->where('status', 'approved')->orderBy('id')->pluck('id');
            $doctorsOff = $linkIds->slice(max(0, (int) $free->max_doctors))->values();
            if ($doctorsOff->isNotEmpty()) {
                DB::table('clinic_doctor')->whereIn('id', $doctorsOff->all())->update(['status' => self::CLINIC_SUSPENDED, 'updated_at' => now()]);
            }

            return ['addresses_off' => $addressesOff->count(), 'doctors_off' => $doctorsOff->count(), 'address_ids' => $addressesOff->all()];
        });

        Log::info('plans.clinic_downgrade', ['clinic_id' => $clinicId, 'from_plan_id' => $fromPlanId, 'to_plan_id' => $free->id, 'reason' => $reason, 'addresses_off' => $summary['addresses_off'], 'doctors_off' => $summary['doctors_off']]);

        PlanEvent::record($type, $userId, [
            'from_plan_id' => $fromPlanId ? (int) $fromPlanId : null,
            'to_plan_id'   => (int) $free->id,
            'reason'       => $reason,
            'meta'         => ['addresses_off' => $summary['addresses_off'], 'doctors_off' => $summary['doctors_off'], 'addresses_off_ids' => $summary['address_ids']],
        ]);

        return ['addresses_off' => $summary['addresses_off'], 'doctors_off' => $summary['doctors_off']];
    }

    /**
     * Al activar un plan con más cupo, vuelven lo que la bajada había desactivado: los especialistas pausados y las
     * sedes de la última bajada, hasta el límite del plan.
     *
     * @return array{doctors:int, addresses:int}
     */
    public function restoreClinicOverflow(int $clinicId, int $userId, Plan $plan): array
    {
        $doctors = 0;
        $addresses = 0;

        $approved = DB::table('clinic_doctor')->where('clinic_id', $clinicId)->where('status', 'approved')->count();
        $room = max(0, (int) $plan->max_doctors - $approved);
        if ($room > 0) {
            $ids = DB::table('clinic_doctor')->where('clinic_id', $clinicId)->where('status', self::CLINIC_SUSPENDED)->orderBy('id')->limit($room)->pluck('id');
            if ($ids->isNotEmpty()) {
                DB::table('clinic_doctor')->whereIn('id', $ids->all())->update(['status' => 'approved', 'updated_at' => now()]);
                $doctors = $ids->count();
            }
        }

        $event = PlanEvent::where('user_id', $userId)->whereIn('type', ['expired', 'downgraded'])->orderByDesc('id')->first();
        $offIds = (array) (($event?->meta ?? [])['addresses_off_ids'] ?? []);
        if ($offIds) {
            $active = DB::table('addresses')->where('clinic_id', $clinicId)->whereNull('doctor_id')->where('type', 'physical')->whereNull('deleted_at')->where('status', 1)->count();
            $room = max(0, (int) $plan->max_addresses - $active);
            if ($room > 0) {
                $ids = DB::table('addresses')->whereIn('id', $offIds)->where('clinic_id', $clinicId)->whereNull('deleted_at')->where('status', 0)
                    ->orderBy('created_at')->orderBy('id')->limit($room)->pluck('id');
                if ($ids->isNotEmpty()) {
                    DB::table('addresses')->whereIn('id', $ids->all())->update(['status' => 1, 'updated_at' => now()]);
                    $addresses = $ids->count();
                }
            }
        }

        if ($doctors || $addresses) {
            Log::info('plans.clinic_restore', ['clinic_id' => $clinicId, 'plan_id' => $plan->id, 'doctors' => $doctors, 'addresses' => $addresses]);
        }

        return ['doctors' => $doctors, 'addresses' => $addresses];
    }

    /**
     * Activa el plan de una suscripción recién aprobada y cierra lo que reemplaza:
     *  - los periodos vigentes de OTRO plan se cortan en este momento (su saldo ya se descontó al cobrar);
     *  - si el plan nuevo es más barato que el que tenía, se aplican sus topes (sedes y especialistas sobrantes).
     * Úsalo siempre que un pago de plan se apruebe; activatePlan() queda para restaurar un plan.
     *
     * @return array{activated:bool, replaced:array<int,array{id:int, plan_id:int, starts_at:?string, ends_at:string}>}
     */
    public function activateAndSettle(Subscription $s): array
    {
        $user = User::find($s->doctor_id);
        $before = $user ? $this->ownerPlan($user) : null;
        $new = Plan::find($s->plan_id);
        $now = now();

        $replaced = [];
        $others = Subscription::where('doctor_id', $s->doctor_id)->where('status', 'approved')
            ->where('plan_id', '!=', $s->plan_id)->where('id', '!=', $s->id)->where('ends_at', '>', $now)->get();
        foreach ($others as $o) {
            $replaced[] = ['id' => (int) $o->id, 'plan_id' => (int) $o->plan_id, 'starts_at' => $o->starts_at?->toDateTimeString(), 'ends_at' => $o->ends_at->toDateTimeString()];
            $o->update($o->starts_at && $o->starts_at->gt($now) ? ['starts_at' => $now, 'ends_at' => $now] : ['ends_at' => $now]);
        }

        // Plan más barato que el anterior: primero los topes (deja el plan y el historial correctos), luego se activa.
        if ($user && $before && $new && (int) $before->id !== (int) $new->id && (float) $new->price < (float) $before->price) {
            if ($doctor = $this->doctorOf($user)) {
                $this->downgradeToFree($doctor, $new, 'cambio a un plan menor', 'downgraded');
            } elseif ($clinicId = $this->clinicIdOf((int) $user->id)) {
                $this->downgradeClinicToFree($clinicId, (int) $user->id, $new, 'cambio a un plan menor', 'downgraded');
            }
        }

        return ['activated' => $this->activatePlan($s), 'replaced' => $replaced];
    }

    /**
     * Si se reembolsa o anula el pago de una subida, los periodos que esa subida había cortado vuelven a su vencimiento
     * original (si todavía no pasó). La lista queda en el evento `upgraded` de esa suscripción.
     */
    public function restoreReplacedPeriods(Subscription $voided): int
    {
        $event = PlanEvent::where('subscription_id', $voided->id)->whereIn('type', ['upgraded', 'changed'])->orderByDesc('id')->first();
        $restored = 0;

        foreach ((array) (($event?->meta ?? [])['replaced'] ?? []) as $r) {
            $ends = Carbon::parse((string) ($r['ends_at'] ?? ''));
            if ($ends->lte(now())) {
                continue;
            }
            $restored += Subscription::whereKey((int) $r['id'])->where('status', 'approved')
                ->update(array_filter(['ends_at' => $ends, 'starts_at' => !empty($r['starts_at']) ? Carbon::parse($r['starts_at']) : null], fn ($v) => $v !== null));
        }

        return $restored;
    }

    /** Deja el plan del médico igual al de la suscripción aprobada. */
    public function activatePlan(Subscription $s): bool
    {
        $doctorId = Doctor::where('user_id', $s->doctor_id)->value('id');
        if (!$doctorId) {
            // Clínica: su plan vive en clinic_settings.
            $clinicId = DB::table('clinics')->where('user_id', $s->doctor_id)->value('id');
            if ($clinicId && DB::table('clinic_settings')->where('clinic_id', $clinicId)->exists()) {
                DB::table('clinic_settings')->where('clinic_id', $clinicId)->update(['plan_id' => $s->plan_id, 'updated_at' => now()]);
                try {
                    $clinicPlan = Plan::find($s->plan_id);
                    if ($clinicPlan) {
                        $this->restoreClinicOverflow((int) $clinicId, (int) $s->doctor_id, $clinicPlan);
                    }
                } catch (\Throwable $e) {
                    Log::warning('plans: no se pudo restaurar lo que la bajada había desactivado', ['clinic_id' => $clinicId, 'error' => $e->getMessage()]);
                }

                return true;
            }
        }

        if (!$doctorId) {
            Log::warning('plans: suscripción aprobada sin perfil de médico (¿clínica?)', ['subscription_id' => $s->id, 'user_id' => $s->doctor_id]);

            return false;
        }
        DoctorSetting::where('doctor_id', $doctorId)->update(['plan_id' => $s->plan_id]);

        return true;
    }

    /** Qué pasará al pasar a un plan menor (para la pantalla de confirmación). */
    public function downgradePreview(Doctor $doctor, Plan $plan): array
    {
        $own = DB::table('addresses')->where('doctor_id', $doctor->id)->whereNull('clinic_id')->whereNull('deleted_at')->where('status', 1)->count();
        $services = (int) DB::table('service_specialty')->where('user_id', $doctor->user_id)->distinct()->count('service_id');

        return [
            'addresses_total' => $own,
            'addresses_keep' => min($own, (int) $plan->max_addresses),
            'addresses_off' => max(0, $own - (int) $plan->max_addresses),
            'services_total' => $services,
            'services_limit' => (int) $plan->max_services,
        ];
    }

    /**
     * Pasa al médico al plan gratuito. Las sedes propias más antiguas siguen activas hasta el límite
     * del plan; el resto se desactiva (no se borra nada).
     */
    public function downgradeToFree(Doctor $doctor, Plan $free, string $reason, string $type = 'downgraded'): array
    {
        $fromPlanId = DoctorSetting::where('doctor_id', $doctor->id)->value('plan_id');

        $summary = DB::transaction(function () use ($doctor, $free, $reason) {
            $before = DoctorSetting::where('doctor_id', $doctor->id)->value('plan_id');
            DoctorSetting::where('doctor_id', $doctor->id)->update(['plan_id' => $free->id]);

            $ids = DB::table('addresses')->where('doctor_id', $doctor->id)->whereNull('clinic_id')->whereNull('deleted_at')->where('status', 1)
                ->orderBy('created_at')->orderBy('id')->pluck('id');
            $off = $ids->slice((int) $free->max_addresses)->values();
            if ($off->isNotEmpty()) {
                DB::table('addresses')->whereIn('id', $off->all())->update(['status' => 0, 'updated_at' => now()]);
            }

            $summary = $this->downgradePreview($doctor, $free);
            $summary['addresses_off'] = $off->count();
            Log::info('plans.downgrade', ['doctor_id' => $doctor->id, 'from_plan_id' => $before, 'to_plan_id' => $free->id, 'reason' => $reason, 'addresses_off' => $off->count(), 'services_total' => $summary['services_total'], 'services_limit' => $summary['services_limit']]);

            return $summary;
        });

        // Historial del plan (nunca debe romper la bajada si falla).
        PlanEvent::record($type, (int) $doctor->user_id, [
            'from_plan_id' => $fromPlanId ? (int) $fromPlanId : null,
            'to_plan_id'   => (int) $free->id,
            'reason'       => $reason,
            'meta'         => ['addresses_off' => (int) $summary['addresses_off']],
        ]);

        return $summary;
    }
}
