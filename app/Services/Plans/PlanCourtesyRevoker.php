<?php

declare(strict_types=1);

namespace App\Services\Plans;

use App\Enums\PaymentKind;
use App\Enums\PaymentTransactionStatus;
use App\Mail\PlanCourtesyEndedMail;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Retirar una cortesía de plan (PlanCourtesy). No hay lógica de bajada propia: se reutiliza PlanRefundService::withdraw,
 * el mismo camino que retira un plan cuando se devuelve o se anula un pago (suscripción a `voided`, periodos restaurados,
 * bajada al plan gratuito con sus reglas de sedes y especialistas, evento en plan_events). Aquí solo se decide qué cortesía
 * se puede retirar, se anula su pago (no hubo dinero que devolver) y se avisa al usuario con un correo propio.
 */
final class PlanCourtesyRevoker
{
    public const EVENT = 'courtesy_revoked';

    public function __construct(
        private readonly PlanRules $rules,
        private readonly PlanRefundService $refunds,
    ) {
    }

    /**
     * Cortesía vigente de una cuenta: su suscripción aprobada más reciente, si se registró como cortesía y sigue siendo su plan actual.
     *
     * @return array{subscription:Subscription, payment:Payment, data:array, plan:\App\Models\Plan}|null
     */
    public function activeCourtesy(User $user): ?array
    {
        $found = $this->activeAmong(collect([$user]))[(int) $user->id] ?? null;
        $plan  = $found ? $this->rules->ownerPlan($user) : null;

        if (!$found || !$plan || (float) $plan->price <= 0 || (int) $plan->id !== (int) $found['subscription']->plan_id) {
            return null;
        }

        return $found + ['plan' => $plan];
    }

    /**
     * Para el directorio: de varias cuentas a la vez, cuáles tienen como último plan aprobado una cortesía (2 consultas en total).
     *
     * @param  Collection<int, User> $users
     * @return array<int, array{subscription:Subscription, payment:Payment, data:array}>
     */
    public function activeAmong(Collection $users): array
    {
        $ids = $users->whereIn('role', ['doctor', 'clinic'])->pluck('id')->filter()->all();
        if (!$ids) {
            return [];
        }

        $latest = Subscription::whereIn('doctor_id', $ids)->where('status', 'approved')->orderBy('id')->get()->keyBy('doctor_id');
        if ($latest->isEmpty()) {
            return [];
        }

        $payments = Payment::where('kind', PaymentKind::Subscription->value)
            ->where('status', 'approved')
            ->whereIn('payable_id', $latest->pluck('id')->all())
            ->get()->keyBy('payable_id');

        $out = [];
        foreach ($latest as $userId => $sub) {
            $payment = $payments->get($sub->id);
            $data    = $payment ? PlanCourtesy::fromPayment($payment) : null;
            if ($payment && $data) {
                $out[(int) $userId] = ['subscription' => $sub, 'payment' => $payment, 'data' => $data];
            }
        }

        return $out;
    }

    /**
     * Retira la cortesía vigente. Devuelve el resultado de PlanRefundService::withdraw (para avisar con notify()).
     *
     * @return array<string,mixed>
     * @throws DomainException si no hay cortesía que retirar o no se puede.
     */
    public function revoke(User $user, User $admin, string $reason): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new DomainException('Escribe el motivo para retirar la cortesía.');
        }

        return DB::transaction(function () use ($user, $admin, $reason) {
            User::whereKey($user->id)->lockForUpdate()->first(); // un solo retiro a la vez por cuenta

            $found = $this->activeCourtesy($user);
            if (!$found) {
                throw new DomainException('Esta cuenta no tiene una cortesía vigente que retirar.');
            }

            $payment = Payment::whereKey($found['payment']->id)->lockForUpdate()->firstOrFail();
            if ((int) $payment->total_in_cents !== 0) {
                throw new DomainException('Este pago tiene un valor cobrado: no es una cortesía sin costo. Se maneja desde Reembolsos de planes.');
            }
            if (!$payment->status->canTransitionTo(PaymentTransactionStatus::Voided)) {
                throw new DomainException('El pago de esta cortesía ya no se puede anular (estado: ' . $payment->status->label() . ').');
            }

            $payment->update(['status' => PaymentTransactionStatus::Voided]);

            return $this->refunds->withdraw(
                $found['subscription'],
                'cortesía retirada por administración: ' . mb_substr($reason, 0, 160),
                (int) $payment->id,
                ['courtesy' => true, 'admin_id' => (int) $admin->id, 'revoke_reason' => mb_substr($reason, 0, 160), 'reference' => $payment->reference],
                self::EVENT,
            );
        });
    }

    /** Correo al usuario. Va aparte para enviarlo cuando la transacción ya terminó. Un fallo del correo no deshace nada. */
    public function notify(array $out): void
    {
        $user = $out['user'] ?? null;
        if (empty($out['changed']) || !$user || !$user->email) {
            return;
        }

        try {
            $kept = $out['kept_until'] ?? null;
            Mail::to($user->email)->send(new PlanCourtesyEndedMail(
                (string) $user->name,
                (string) ($out['plan_name'] ?? 'plan'),
                $kept ? $kept->copy()->timezone('America/Bogota')->format('d/m/Y') : null,
                $kept ? null : ($out['to_plan']?->name),
                (int) ($out['addresses_off'] ?? 0),
                (int) ($out['doctors_off'] ?? 0),
                $this->rules->homeFor($user),
            ));
        } catch (\Throwable $e) {
            Log::warning('plans.courtesy_end_mail_failed', ['user_id' => $user->id, 'message' => $e->getMessage()]);
        }
    }
}
