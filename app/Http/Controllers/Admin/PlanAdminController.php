<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DoctorSetting;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Plans\PlanCatalogEditor;
use App\Support\PlanFields;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Editar los planes (precios, cupos, publicaciones, funciones) sin entrar a la base de datos. */
class PlanAdminController extends Controller
{
    public function index()
    {
        $plans = Plan::query()->orderBy('applicable_role')->orderBy('price')->get();

        return view('administrator.plans.index', [
            'plans'    => $plans,
            'doctors'  => $this->counts(fn () => DoctorSetting::query()->selectRaw('plan_id, count(*) as n')->groupBy('plan_id')->pluck('n', 'plan_id')),
            'clinics'  => $this->counts(fn () => DB::table('clinic_settings')->selectRaw('plan_id, count(*) as n')->groupBy('plan_id')->pluck('n', 'plan_id')),
            'subs'     => $this->counts(fn () => $this->activeSubscriptions()),
        ]);
    }

    public function edit(Plan $plan)
    {
        return view('administrator.plans.edit', [
            'plan'       => $plan,
            'groups'     => PlanFields::groups(),
            'activeSubs' => (int) ($this->counts(fn () => $this->activeSubscriptions())[$plan->id] ?? 0),
        ]);
    }

    public function update(Request $request, Plan $plan, PlanCatalogEditor $editor)
    {
        $data = $request->validate(PlanFields::rules(), [], PlanFields::attributes());
        foreach (PlanFields::booleanKeys() as $key) {
            $data[$key] = $request->boolean($key);
        }

        $result = $editor->apply($plan, $data, $request->user()?->id);
        if (!$result['ok']) {
            return back()->withInput()->withErrors($result['errors']);
        }

        $msg = $result['changes'] ? 'Plan «' . $plan->name . '» actualizado.' : 'No hubo cambios en el plan.';

        return redirect()->route('administrator.plans.index')->with('status', $msg);
    }

    /** Suscripciones aprobadas y vigentes por plan. */
    private function activeSubscriptions()
    {
        return Subscription::query()->where('status', 'approved')->where('ends_at', '>', now())
            ->selectRaw('plan_id, count(*) as n')->groupBy('plan_id')->pluck('n', 'plan_id');
    }

    /** Un conteo que falle no debe tumbar la pantalla. */
    private function counts(\Closure $query): array
    {
        return (array) rescue(fn () => $query()->all(), [], false);
    }
}
