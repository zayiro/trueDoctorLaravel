<?php

namespace App\Http\Controllers;

use App\Services\Questions\QuestionFollowups;
use Illuminate\Http\Request;

/** Baja de los correos de seguimiento desde el enlace firmado del correo (sin iniciar sesión). Siempre un mensaje amable. */
class QuestionFollowupController extends Controller
{
    public function unsubscribe(Request $request, int $followup, QuestionFollowups $service)
    {
        if (! $request->hasValidSignature() || ! $service->unsubscribe($followup)) {
            return response()->view('questions.message', [
                'title' => 'Este enlace ya no es válido',
                'text'  => 'Puede que esté incompleto o que ya te hayas dado de baja. Si sigues recibiendo correos que no quieres, escríbenos desde la página de contacto y lo resolvemos.',
                'cta'   => ['label' => 'Ir a OpenDoctor', 'url' => url('/')],
            ]);
        }

        return response()->view('questions.message', [
            'title' => 'Listo, no te escribiremos más',
            'text'  => 'Te diste de baja de los correos de seguimiento y borramos tu correo de ese seguimiento. Tu pregunta y sus respuestas siguen igual.',
            'cta'   => ['label' => 'Ir a OpenDoctor', 'url' => url('/')],
        ]);
    }
}
