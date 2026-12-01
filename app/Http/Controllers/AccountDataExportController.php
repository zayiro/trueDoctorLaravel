<?php

namespace App\Http\Controllers;

use App\Services\Accounts\AccountDataExporter;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * El usuario descarga una copia de sus propios datos. Se genera en el momento, se entrega y se borra del servidor:
 * no se guarda ninguna copia ni se envía por correo.
 */
class AccountDataExportController extends Controller
{
    public function download(Request $request, AccountDataExporter $exporter)
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, ['patient', 'doctor', 'clinic'], true)) {
            return back()->withErrors(['password' => 'Esta cuenta no tiene datos para descargar desde aquí.'], 'export');
        }

        if (trim((string) $request->input('password')) === '') {
            return back()->withErrors(['password' => 'Escribe tu contraseña para confirmar que eres tú.'], 'export');
        }

        if (! Hash::check((string) $request->input('password'), (string) $user->password)) {
            return back()->withErrors(['password' => 'La contraseña no es correcta.'], 'export');
        }

        try {
            $file = $exporter->build($user);
        } catch (DomainException $e) {
            return back()->withErrors(['password' => $e->getMessage()], 'export');
        } catch (Throwable $e) {
            Log::error('account.data.export_failed', ['user_id' => $user->id, 'error' => $e->getMessage(), 'file' => basename($e->getFile()) . ':' . $e->getLine()]);

            return back()->withErrors(['password' => 'No pudimos preparar tu descarga ahora. Intenta de nuevo en unos minutos.'], 'export');
        }

        Log::info('account.data.export', ['user_id' => $user->id, 'role' => $user->role]);

        return response()->download($file['path'], $file['name'], ['Content-Type' => $file['mime']])->deleteFileAfterSend(true);
    }
}
