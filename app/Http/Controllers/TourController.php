<?php

namespace App\Http\Controllers;

use App\Support\Tour\TourSteps;

/** Recorrido guiado público: «Soy médico» / «Soy clínica». Solo lee TourSteps. */
class TourController extends Controller
{
    public function show()
    {
        return view('public.tour', ['audiences' => TourSteps::audiences()]);
    }
}
