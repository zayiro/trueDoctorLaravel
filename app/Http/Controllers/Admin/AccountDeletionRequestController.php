<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AccountDeletionMail;
use App\Models\AccountDeletionRequest;
use App\Services\Accounts\AccountDeletionGuard;
use App\Services\Accounts\AccountEraser;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Bandeja del administrador: solicitudes de eliminación de cuenta. Solo aquí se ejecuta una eliminación.
 */
class AccountDeletionRequestController extends Controller
{
    public function index(): View
    {
        $guard = app(AccountDeletionGuard::class);

        $pending = AccountDeletionRequest::query()->with('user')
            ->where('status', AccountDeletionRequest::PENDING)->orderBy('scheduled_for')->get();

        foreach ($pending as $r) {
            $r->setAttribute('blockers', $r->user ? $guard->blockers($r->user) : ['la cuenta ya no existe']);
        }

        $history = AccountDeletionRequest::query()
            ->where('status', '!=', AccountDeletionRequest::PENDING)->latest('updated_at')->limit(50)->get();

        return view('administrator.deletion-requests.index', ['pending' => $pending, 'history' => $history]);
    }

    public function execute(AccountDeletionRequest $deletionRequest): RedirectResponse
    {
        if (! $deletionRequest->isPending()) {
            return back()->with('error', 'Esta solicitud ya fue resuelta.');
        }

        $user = $deletionRequest->user;
        if (! $user) {
            return back()->with('error', 'La cuenta de esta solicitud ya no existe.');
        }

        if (! $deletionRequest->isDue()) {
            return back()->with('error', 'Aún no se cumple el plazo de espera (' . $deletionRequest->scheduled_for->locale('es')->translatedFormat('j \d\e F \d\e Y') . ').');
        }

        $name = (string) $user->name;
        $email = (string) $user->email;

        try {
            app(AccountEraser::class)->erase($user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            Log::error('account.deletion.execute_failed', ['request_id' => $deletionRequest->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'No pudimos eliminar la cuenta. No se cambió nada; inténtalo de nuevo o revisa el registro.');
        }

        $deletionRequest->forceFill([
            'status' => AccountDeletionRequest::EXECUTED,
            'resolved_at' => now(),
            'resolved_by' => Auth::id(),
        ])->save();

        Log::info('account.deletion.executed', ['request_id' => $deletionRequest->id, 'by' => Auth::id()]);
        $this->send($email, new AccountDeletionMail('executed', ['name' => $name]));

        return back()->with('success', 'Cuenta eliminada.');
    }

    /** Médicos y clínicas con historial: se desactivan en vez de eliminarse. */
    public function deactivate(Request $request, AccountDeletionRequest $deletionRequest): RedirectResponse
    {
        if (! $deletionRequest->isPending() || ! $deletionRequest->user) {
            return back()->with('error', 'Esta solicitud ya no se puede resolver.');
        }

        $user = $deletionRequest->user;
        $table = match ($user->role) {
            'doctor' => 'doctors',
            'clinic' => 'clinics',
            default => null,
        };

        if ($table === null) {
            return back()->with('error', 'Solo médicos y clínicas se desactivan aquí. Para pacientes usa «Cerrar sin eliminar» y desactiva la cuenta en Usuarios.');
        }

        try {
            DB::table($table)->where('user_id', $user->id)->update(['active' => false]);
        } catch (Throwable $e) {
            Log::error('account.deletion.deactivate_failed', ['request_id' => $deletionRequest->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'No pudimos desactivar la cuenta.');
        }

        return $this->finish($deletionRequest, trim((string) $request->input('note')) ?: 'Cuenta desactivada: hay datos que debemos conservar.', true);
    }

    public function close(Request $request, AccountDeletionRequest $deletionRequest): RedirectResponse
    {
        $note = trim((string) $request->input('note'));
        if ($note === '') {
            return back()->with('error', 'Escribe una nota para explicarle al usuario por qué no se elimina.');
        }
        if (mb_strlen($note) > 500) {
            return back()->with('error', 'La nota es muy larga (máximo 500 caracteres).');
        }

        return $this->finish($deletionRequest, $note, false);
    }

    private function finish(AccountDeletionRequest $req, string $note, bool $deactivated): RedirectResponse
    {
        if (! $req->isPending()) {
            return back()->with('error', 'Esta solicitud ya fue resuelta.');
        }

        $req->forceFill([
            'status' => AccountDeletionRequest::CLOSED,
            'resolved_at' => now(),
            'resolved_by' => Auth::id(),
            'admin_note' => $note,
        ])->save();

        Log::info('account.deletion.closed', ['request_id' => $req->id, 'by' => Auth::id(), 'deactivated' => $deactivated]);

        $this->send((string) $req->email, new AccountDeletionMail('closed', [
            'name' => (string) $req->name, 'note' => $note, 'deactivated' => $deactivated,
        ]));

        return back()->with('success', $deactivated ? 'Cuenta desactivada y solicitud cerrada.' : 'Solicitud cerrada sin eliminar la cuenta.');
    }

    private function send(string $to, AccountDeletionMail $mail): void
    {
        if ($to === '') {
            return;
        }

        try {
            Mail::to($to)->send($mail);
        } catch (Throwable $e) {
            Log::warning('account.deletion.mail_failed', ['kind' => $mail->kind, 'error' => $e->getMessage()]);
        }
    }
}
