<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\Payments\PlanCheckout;
use App\Services\Plans\PlanIntent;
use App\Services\Plans\PlanRules;
use Illuminate\Support\Facades\Auth;

/**
 * Pantallas previas al pago de un plan (resumen, confirmación de plan gratis) y el inicio del cobro.
 * El cobro, la confirmación y el resultado viven en la capa de pagos (PlanCheckout, PaymentService,
 * ConfirmPlanOnPaymentApproved y PlanPaymentResultController); aquí no se llama a Wompi directamente. // planes-legacy
 */
class SubscriptionController extends Controller
{
    /**
     * Muestra la página del plan con botón de pagar.
     */
    public function show(Plan $plan)
    {
        if (Auth::guest()) {
            return $this->guestToRegister($plan); // desde la pantalla del plan
        }

        // Reglas de plan (planreglas): subir siempre; bajar solo cuando termina el tiempo pagado; sin pagar dos veces el mismo plan vigente.
        $rules = app(PlanRules::class);
        $decision = $rules->evaluate(Auth::user(), $plan);
        if (!$decision['ok']) {
            return redirect($rules->homeFor(Auth::user()))->with('error', $decision['message']);
        }

        // Plan gratuito permitido: pantalla de confirmación (nunca se cobra ni se cambia con un solo clic).
        if ((float) $plan->price <= 0) {
            $doctor = $rules->doctorOf(Auth::user());

            return view('plans.downgrade', [
                'plan'    => $plan,
                'preview' => $rules->downgradePreview($doctor, $plan),
            ]);
        }

        $quote = $rules->quote(Auth::user(), $plan);

        return view('plans.subscribe', compact('plan', 'quote'));
    }

    /**
     * Redirige al checkout de Wompi.
     */
    public function checkout(Plan $plan)
    {
        if (Auth::guest()) {
            return $this->guestToRegister($plan); // desde el botón de pago
        }

        // Mismas reglas que al mostrar el plan: el servidor decide, no la pantalla.
        $rules = app(PlanRules::class);
        $decision = $rules->evaluate(Auth::user(), $plan);
        if (!$decision['ok']) {
            return redirect($rules->homeFor(Auth::user()))->with('error', $decision['message']);
        }
        if ((float) $plan->price <= 0) {
            return redirect($rules->homeFor(Auth::user()))->with('error', 'El plan gratuito no requiere pago.');
        }

        // planpagos: el cobro queda en `payments` (tipo suscripción) y la pasarela devuelve al médico a /payments/return/{referencia}.
        try {
            $checkout = app(PlanCheckout::class);
            $payment  = $checkout->start(Auth::user(), $plan);

            $url = $checkout->checkoutUrl($payment);
            app(PlanIntent::class)->forget(); // el plan elegido ya está en pago

            return redirect()->away($url);
        } catch (\Throwable $e) {
            \Log::error('plans.checkout_failed', ['user_id' => Auth::id(), 'plan_id' => $plan->id, 'error' => $e->getMessage()]);

            return redirect($rules->homeFor(Auth::user()))->with('error', 'No pudimos iniciar el pago. Inténtalo de nuevo en unos segundos.');
        }
    }

    /**
     * Tras registrarse e iniciar sesión (Fortify vuelve aquí por la URL pendiente), la persona que había elegido
     * un plan de pago ve su resumen. Las mismas reglas de siempre (PlanRules) deciden si puede comprarlo.
     */
    public function resume(PlanIntent $intent)
    {
        $plan = $intent->peek();

        if (!$plan) {
            return redirect()->route('plans.index')->with('info', 'No tienes un plan pendiente por pagar. Elige el que prefieras.');
        }

        return $this->show($plan);
    }

    /** Invitado que elige un plan de pago: se guarda el plan y se le lleva a crear su cuenta (la del rol del plan). */
    private function guestToRegister(Plan $plan)
    {
        app(PlanIntent::class)->remember($plan);
        session(['url.intended' => route('plans.resume')]); // Fortify lo usa al iniciar sesión

        return redirect()->route($plan->applicable_role === 'clinic' ? 'clinic.register' : 'partner.register');
    }
}
