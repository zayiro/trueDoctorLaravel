<?php

declare(strict_types=1);

namespace App\Services\Plans;

use App\Enums\PaymentKind;
use App\Mail\PlanCourtesyMail;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Payments\PaymentService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Cortesía de plan: OpenDoctor le regala a un médico o clínica en plan gratuito el plan de pago por todo su periodo.
 *
 * No hay un camino aparte: se registra como un pago de plan con total 0 (PaymentService::settleWithoutCharge) y de ahí lo
 * confirma el mismo listener que confirma cualquier pago (ConfirmPlanOnPaymentApproved). Por eso el periodo, los avisos de
 * vencimiento, los días de gracia y la bajada al plan gratuito son los de siempre. En `payments` queda con el valor de lista,
 * descuento del 100 % y total 0, y en el payload quién la dio y por qué: no suma a los ingresos.
 * El plan que se regala a cada tipo de cuenta está en settings (courtesy_plan_doctor / courtesy_plan_clinic: slug del plan).
 */
final class PlanCourtesy
{
    public const SETTING_PREFIX = 'courtesy_plan_';

    /** Condición SQL para dejar fuera de las estadísticas de ventas los pagos de cortesía (sin alias de tabla: columna payments.payload). */
    public const NOT_COURTESY_SQL = 'COALESCE(JSON_CONTAINS_PATH(payload, \'one\', \'$.courtesy\'), 0) = 0';

    public function __construct(
        private readonly PlanRules $rules,
        private readonly PaymentService $payments,
    ) {
    }

    /** Plan que se regala a este tipo de cuenta (según settings), o null si no está configurado o no es válido. */
    public function planFor(User $user): ?Plan
    {
        if (!in_array($user->role, ['doctor', 'clinic'], true)) {
            return null;
        }

        $slug = trim((string) Setting::get(self::SETTING_PREFIX . $user->role, ''));

        return $slug === ''
            ? null
            : Plan::where('slug', $slug)->where('active', true)->where('applicable_role', $user->role)->first();
    }

    public function currentPlanName(User $user): ?string
    {
        return $this->rules->ownerPlan($user)?->name;
    }

    /**
     * ¿Se le puede dar la cortesía ahora? Solo a cuentas en plan gratuito, con las mismas reglas de siempre (PlanRules).
     *
     * @return array{ok:bool, message:string, plan:?Plan}
     */
    public function check(User $user): array
    {
        $no = fn (string $message, ?Plan $plan = null) => ['ok' => false, 'message' => $message, 'plan' => $plan];

        if (!in_array($user->role, ['doctor', 'clinic'], true)) {
            return $no('La cortesía solo aplica a médicos y clínicas.');
        }

        $plan = $this->planFor($user);
        if (!$plan) {
            return $no('No hay un plan de cortesía configurado para este tipo de cuenta.');
        }
        if ((float) $plan->price <= 0) {
            return $no('El plan de cortesía configurado es gratuito.');
        }

        if ($user->role === 'doctor' ? !$this->rules->doctorOf($user) : !$this->rules->clinicIdOf((int) $user->id)) {
            return $no('Esta cuenta no tiene perfil de ' . ($user->role === 'doctor' ? 'médico' : 'clínica') . ' para activarle el plan.', $plan);
        }

        $current = $this->rules->ownerPlan($user);
        if ($current && (float) $current->price > 0) {
            return $no("{$user->name} ya tiene el {$current->name}. La cortesía solo se da a cuentas en plan gratuito.", $plan);
        }

        $decision = $this->rules->evaluate($user, $plan);
        if (!$decision['ok'] || $decision['kind'] !== 'upgrade') {
            return $no($decision['message'] !== '' ? $decision['message'] : 'Este cambio de plan no se puede aplicar ahora.', $plan);
        }

        return ['ok' => true, 'message' => '', 'plan' => $plan];
    }

    /**
     * Regala el plan. Crea la suscripción y la registra como compra sin cobro; al confirmarse el pago, el listener activa el plan.
     *
     * @throws DomainException si no se puede dar.
     */
    public function grant(User $user, User $admin, string $reason): Payment
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new DomainException('Escribe el motivo de la cortesía.');
        }

        return DB::transaction(function () use ($user, $admin, $reason) {
            User::whereKey($user->id)->lockForUpdate()->first(); // un solo otorgamiento a la vez por cuenta

            $check = $this->check($user);
            if (!$check['ok']) {
                throw new DomainException($check['message']);
            }

            /** @var Plan $plan */
            $plan  = $check['plan'];
            $cents = (int) round(((float) $plan->price) * 100);

            $subscription = Subscription::create([
                'doctor_id'       => $user->id,
                'plan_id'         => $plan->id,
                'wompi_reference' => 'TMP-' . strtoupper((string) Str::ulid()), // se reemplaza por la referencia del pago
                'status'          => 'pending',
                'amount_in_cents' => 0,
                'currency'        => 'COP',
                'starts_at'       => now(),
                'ends_at'         => now()->addDays($plan->durationDays()), // el listener fija el periodo real (PlanRules::periodFor)
            ]);

            $payment = $this->payments->settleWithoutCharge(
                payable: $subscription,
                payer: $user,
                kind: PaymentKind::Subscription,
                baseInCents: $cents,
                commissionInCents: 0,
                discountInCents: $cents,
                payload: ['courtesy' => ['reason' => mb_substr($reason, 0, 160), 'granted_by' => (int) $admin->id, 'plan_id' => (int) $plan->id]],
            );

            $subscription->update(['wompi_reference' => $payment->reference]);

            Log::info('plans.courtesy_granted', ['user_id' => $user->id, 'plan_id' => $plan->id, 'granted_by' => $admin->id, 'payment' => $payment->reference]);

            return $payment;
        });
    }

    /** ¿Es un pago de cortesía? Devuelve sus datos (motivo, quién la dio) o null. */
    public static function fromPayment(Payment $payment): ?array
    {
        return self::fromPayload($payment->payload);
    }

    /** Igual que fromPayment, desde el campo payload suelto (array o JSON), p. ej. una fila de una consulta sin modelo. */
    public static function fromPayload(mixed $payload): ?array
    {
        if (is_string($payload)) {
            $payload = json_decode($payload, true);
        }
        $courtesy = is_array($payload) ? ($payload['courtesy'] ?? null) : null;

        return is_array($courtesy) ? $courtesy : null;
    }

    /** ¿Quedó activo el plan de cortesía? (para decirle al administrador cómo terminó). */
    public function isActive(User $user, Plan $plan): bool
    {
        return (int) ($this->rules->ownerPlan($user)->id ?? 0) === (int) $plan->id;
    }

    /** Correo al usuario avisándole que OpenDoctor le activó el plan. Un fallo del correo nunca deshace la cortesía. */
    public function notify(User $user, Plan $plan, Subscription $subscription): void
    {
        if (!$user->email || !$subscription->ends_at) {
            return;
        }

        try {
            Mail::to($user->email)->send(new PlanCourtesyMail(
                (string) $user->name,
                (string) $plan->name,
                $subscription->ends_at->copy()->timezone('America/Bogota')->format('d/m/Y'),
                $this->rules->homeFor($user),
                $plan->durationLabel(),
                $this->rules->renewWindowDays($plan),
            ));
        } catch (\Throwable $e) {
            Log::warning('plans.courtesy_mail_failed', ['subscription_id' => $subscription->id, 'message' => $e->getMessage()]);
        }
    }
}
