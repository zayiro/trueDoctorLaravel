<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Plans\PlanCourtesy;
use DomainException;
use Illuminate\Http\Request;

/** «Subir a Gold» desde el directorio de usuarios: regala el plan de pago a un médico o clínica en plan gratuito. */
class UserCourtesyController extends Controller
{
    /** Pantalla de confirmación: qué cambia, desde cuándo y hasta cuándo. */
    public function create(Request $request, User $user, PlanCourtesy $courtesy)
    {
        $this->onlyAdmin($request);

        $check = $courtesy->check($user);
        if (!$check['ok']) {
            return redirect()->route('administrator.users.index')->with('error', $check['message']);
        }

        $plan = $check['plan'];

        return view('administrator.users.courtesy', [
            'target'      => $user,
            'plan'        => $plan,
            'currentName' => $courtesy->currentPlanName($user) ?? 'sin plan',
            'startsAt'    => now()->timezone('America/Bogota'),
            'endsAt'      => now()->addDays($plan->durationDays())->timezone('America/Bogota'),
        ]);
    }

    public function store(Request $request, User $user, PlanCourtesy $courtesy)
    {
        $this->onlyAdmin($request);

        $data = $request->validate([
            'reason'  => ['required', 'string', 'min:3', 'max:160'],
            'confirm' => ['accepted'],
        ], [
            'reason.required' => 'Escribe el motivo de la cortesía (queda en el historial).',
            'reason.min'      => 'El motivo es muy corto.',
            'confirm.accepted' => 'Confirma que quieres regalar este plan.',
        ]);

        try {
            $courtesy->grant($user, $request->user(), $data['reason']);
        } catch (DomainException $e) {
            return redirect()->route('administrator.users.index')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            \Log::error('plans.courtesy_failed', ['user_id' => $user->id, 'message' => $e->getMessage()]);

            return redirect()->route('administrator.users.index')->with('error', 'No se pudo activar la cortesía. Revisa el registro de errores.');
        }

        $plan = $courtesy->planFor($user);
        if (!$plan || !$courtesy->isActive($user, $plan)) {
            \Log::critical('plans.courtesy_not_active', ['user_id' => $user->id]);

            return redirect()->route('administrator.users.index')->with('error', "La cortesía quedó registrada pero el plan de {$user->name} no se activó. Revísalo en el historial de planes.");
        }

        return redirect()->route('administrator.users.index')
            ->with('success', "{$user->name} ahora tiene el {$plan->name} por {$plan->durationLabel()}, sin costo. Se le envió un correo.");
    }

    /** Pantalla de confirmación para quitar una cortesía vigente. */
    public function revokeCreate(Request $request, User $user, \App\Services\Plans\PlanCourtesyRevoker $revoker)
    {
        $this->onlyAdmin($request);

        $found = $revoker->activeCourtesy($user);
        if (!$found) {
            return redirect()->route('administrator.users.index')->with('error', 'Esta cuenta no tiene una cortesía vigente que quitar.');
        }

        return view('administrator.users.courtesy-revoke', [
            'target'       => $user,
            'plan'         => $found['plan'],
            'subscription' => $found['subscription'],
            'data'         => $found['data'],
        ]);
    }

    public function revokeStore(Request $request, User $user, \App\Services\Plans\PlanCourtesyRevoker $revoker)
    {
        $this->onlyAdmin($request);

        $data = $request->validate([
            'reason'  => ['required', 'string', 'min:3', 'max:160'],
            'confirm' => ['accepted'],
        ], [
            'reason.required'  => 'Escribe el motivo para quitar la cortesía (queda en el historial).',
            'reason.min'       => 'El motivo es muy corto.',
            'confirm.accepted' => 'Confirma que quieres quitar esta cortesía.',
        ]);

        try {
            $out = $revoker->revoke($user, $request->user(), $data['reason']);
        } catch (DomainException $e) {
            return redirect()->route('administrator.users.index')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            \Log::error('plans.courtesy_revoke_failed', ['user_id' => $user->id, 'message' => $e->getMessage()]);

            return redirect()->route('administrator.users.index')->with('error', 'No se pudo quitar la cortesía. Revisa el registro de errores.');
        }

        if (empty($out['changed'])) {
            return redirect()->route('administrator.users.index')->with('error', 'La cortesía de ' . $user->name . ' ya estaba retirada.');
        }

        $revoker->notify($out);

        $msg = $out['kept_until']
            ? "Cortesía retirada. {$user->name} conserva su plan hasta el " . $out['kept_until']->copy()->timezone('America/Bogota')->format('d/m/Y') . ' por un periodo anterior. Se le envió un correo.'
            : "Cortesía retirada. {$user->name} pasó al " . ($out['to_plan']->name ?? 'plan gratuito') . '. Se le envió un correo.';

        return redirect()->route('administrator.users.index')->with('success', $msg);
    }

    private function onlyAdmin(Request $request): void
    {
        abort_unless($request->user() && $request->user()->role === 'admin', 403);
    }
}
