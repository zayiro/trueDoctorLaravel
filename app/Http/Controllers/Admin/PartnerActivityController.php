<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\PartnerActivityReport;
use Illuminate\Http\Request;

/** Actividad de médicos y clínicas (citas, publicaciones, galería). Solo lee: todo el cálculo vive en PartnerActivityReport. */
class PartnerActivityController extends Controller
{
    public function index(Request $request, PartnerActivityReport $report)
    {
        $tab = $request->query('tab') === 'clinics' ? 'clinics' : 'doctors';
        $filters = $report->filters($request->query());
        $data = $report->report($tab, $filters, (int) $request->query('page', 1), $request->url(), $request->query());

        return view('administrator.activity.index', [
            'tab'      => $tab,
            'section'  => $filters['section'],
            'filters'  => $filters,
            'statuses' => $report->statusColumns(),
            'rows'     => $data['rows'],
            'totals'   => $data['totals'],
        ]);
    }
}
