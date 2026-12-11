<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Appointments\AppointmentClosure;

/** «Citas por cerrar»: confirmadas que ya terminaron y esperan una decisión (la regla vive en AppointmentClosure). */
class AppointmentReviewController extends Controller
{
    public function index(AppointmentClosure $closure)
    {
        $items = $closure->reviewList();

        return view('administrator.appointments-review.index', [
            'items'   => $items,
            'reasons' => $items->mapWithKeys(fn ($a) => [$a->id => $closure->reviewReason($a)])->all(),
        ]);
    }
}
