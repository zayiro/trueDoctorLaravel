<?php

namespace App\Http\Controllers;

use App\Services\Certificates\DoctorSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * El doctor carga o actualiza SU firma electrónica (dibujada o imagen). Sin firma no puede emitir certificados.
 * Pide la contraseña para guardar, de modo que no la cambie quien solo tenga la sesión abierta.
 * No toca Zoom, pagos ni la historia clínica.
 */
class PartnerSignatureController extends Controller
{
    private function doctorOrNull()
    {
        $user = Auth::user();

        return ($user && $user->role === 'doctor') ? $user->doctor : null;
    }

    public function show(DoctorSignature $signature)
    {
        $doctor = $this->doctorOrNull();

        if (!$doctor) {
            return redirect()->route('profile.show')->with('error', 'No encontramos un perfil profesional asociado a tu cuenta.');
        }

        return view('partner.signature.show', [
            'doctor' => $doctor,
            'hasSignature' => $signature->has($doctor),
        ]);
    }

    /** Imagen de la firma actual, solo para su dueño. */
    public function image(DoctorSignature $signature)
    {
        $doctor = $this->doctorOrNull();

        abort_unless($doctor && $signature->has($doctor), 404);

        return $signature->response($doctor);
    }

    public function store(Request $request, DoctorSignature $signature)
    {
        $doctor = $this->doctorOrNull();

        if (!$doctor) {
            return redirect()->route('profile.show')->with('error', 'No encontramos un perfil profesional asociado a tu cuenta.');
        }

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'declaration'      => ['accepted'],
            'signature_data'   => ['nullable', 'string', 'max:2500000'],
            'signature_file'   => ['nullable', 'file', 'max:1024'],
        ], [
            'current_password.required'         => 'Escribe tu contraseña para guardar la firma.',
            'current_password.current_password' => 'La contraseña no es correcta.',
            'declaration.accepted'              => 'Confirma que esta es tu firma para poder guardarla.',
            'signature_file.max'                => 'La imagen de la firma es muy pesada (máximo 1 MB).',
        ]);

        if (!$request->filled('signature_data') && !$request->hasFile('signature_file')) {
            return back()->withErrors(['signature_data' => 'Dibuja tu firma o sube una imagen PNG o JPG.']);
        }

        try {
            $signature->store($doctor, $request->input('signature_data'), $request->file('signature_file'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['signature_data' => $e->getMessage()]);
        } catch (\Throwable $e) {
            Log::error('doctor.signature.failed', ['doctor_id' => $doctor->id, 'error' => substr($e->getMessage(), 0, 300)]);

            return back()->with('error', 'No pudimos guardar tu firma en este momento. Intenta de nuevo en unos minutos; si el problema continúa, contacta a soporte.');
        }

        Log::info('doctor.signature.saved', ['doctor_id' => $doctor->id, 'ip' => $request->ip()]);

        return redirect()->route('partner.signature.show')
            ->with('success', 'Tu firma quedó guardada. Ya puedes emitir certificados. Los que emitiste antes conservan la firma con la que salieron.');
    }
}
