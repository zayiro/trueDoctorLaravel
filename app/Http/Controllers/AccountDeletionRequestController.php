<?php

namespace App\Http\Controllers;

use App\Mail\AccountDeletionMail;
use App\Models\AccountDeletionRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * El usuario NO borra su cuenta: pide que se elimine. La solicitud queda en espera y la ejecuta un administrador.
 */
class AccountDeletionRequestController extends Controller
{
    private const ROLES = ['patient' => 'Paciente', 'doctor' => 'Médico', 'clinic' => 'Clínica'];

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user || $user->role === 'admin') {
            return back()->withErrors(['password' => 'Las cuentas de administrador no se eliminan desde aquí.'], 'deletion');
        }

        $v = Validator::make($request->all(), [
            'password' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ], [
            'password.required' => 'Escribe tu contraseña para confirmar que eres tú.',
            'reason.max' => 'El motivo es muy largo (máximo 1000 caracteres).',
        ]);

        if ($v->fails()) {
            return back()->withErrors($v, 'deletion');
        }

        if (! Hash::check((string) $request->input('password'), (string) $user->password)) {
            return back()->withErrors(['password' => 'La contraseña no es correcta.'], 'deletion');
        }

        $existing = AccountDeletionRequest::query()->where('user_id', $user->id)->where('status', AccountDeletionRequest::PENDING)->first();
        if ($existing) {
            return back()->with('deletion_status', 'Ya tienes una solicitud en espera. Puedes cancelarla cuando quieras.');
        }

        $days = AccountDeletionRequest::graceDays();
        $req = AccountDeletionRequest::create([
            'user_id' => $user->id,
            'role' => $user->role,
            'name' => $user->name,
            'email' => $user->email,
            'reason' => trim((string) $request->input('reason')) !== '' ? trim((string) $request->input('reason')) : null,
            'status' => AccountDeletionRequest::PENDING,
            'requested_at' => now(),
            'scheduled_for' => now()->addDays($days),
        ]);

        Log::info('account.deletion.requested', ['user_id' => $user->id, 'role' => $user->role, 'request_id' => $req->id]);

        $date = $req->scheduled_for->copy()->locale('es')->translatedFormat('j \d\e F \d\e Y');

        $this->send((string) $user->email, new AccountDeletionMail('requested', [
            'name' => (string) $user->name, 'days' => $days, 'date' => $date,
        ]));

        $admins = User::query()->where('role', 'admin')->pluck('email')->filter()->unique()->all();
        foreach ($admins as $adminEmail) {
            $this->send((string) $adminEmail, new AccountDeletionMail('admin', [
                'name' => (string) $user->name,
                'email' => (string) $user->email,
                'roleLabel' => self::ROLES[$user->role] ?? (string) $user->role,
                'reason' => $req->reason,
                'date' => $date,
                'url' => route('administrator.deletion.index'),
            ]));
        }

        return back()->with('deletion_status', 'Recibimos tu solicitud. Te enviamos un correo con los detalles.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return back();
        }

        $n = AccountDeletionRequest::query()
            ->where('user_id', $user->id)
            ->where('status', AccountDeletionRequest::PENDING)
            ->update(['status' => AccountDeletionRequest::CANCELLED, 'cancelled_at' => now(), 'updated_at' => now()]);

        if ($n > 0) {
            Log::info('account.deletion.cancelled', ['user_id' => $user->id]);
        }

        return back()->with('deletion_status', $n > 0
            ? 'Listo, cancelamos tu solicitud. Tu cuenta sigue como siempre.'
            : 'No tenías ninguna solicitud en espera.');
    }

    /** Un fallo de correo nunca debe romper la solicitud. */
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
