<?php

namespace App\Http\Controllers;

use App\Support\TermsAcceptance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Aceptación de Términos/Política desde el aviso del dashboard (cuentas creadas sin casilla o con versión anterior). */
class TermsAcceptanceController extends Controller
{
    public function store(Request $request)
    {
        $user = Auth::user();
        if ($user && TermsAcceptance::needsAcceptance($user)) {
            TermsAcceptance::record($user, 'aviso');
        }

        return redirect()->back(fallback: route('admin.dashboard'))
            ->with('status', 'Listo, quedó registrada tu aceptación de los Términos y la Política de Privacidad. ¡Gracias!');
    }
}
