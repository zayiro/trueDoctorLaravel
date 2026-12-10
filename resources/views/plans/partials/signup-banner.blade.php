{{-- planes-registro: aviso en el registro cuando la persona venía de elegir un plan de pago. Uso: @include('plans.partials.signup-banner', ['role' => 'doctor']) --}}
@php
    $intentPlan = rescue(fn () => app(\App\Services\Plans\PlanIntent::class)->peek(), null);
@endphp
@if ($intentPlan && $intentPlan->applicable_role === ($role ?? null))
    <div role="status" class="mt-6 flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
        <x-ui-icon name="sparkles" class="mt-0.5 h-5 w-5 shrink-0 text-blue-600" />
        <p>
            Elegiste el <strong>{{ $intentPlan->name }}</strong> ({{ '$' . number_format((float) $intentPlan->price, 0, ',', '.') }} COP al año).
            Crea tu cuenta, inicia sesión y seguimos con el pago.
        </p>
    </div>
@endif
