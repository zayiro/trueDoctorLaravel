<?php

// ÚNICA puerta para que el administrador le escriba a usuarios: a una persona o a un grupo. Correo + notificación dentro de la cuenta.
// Los controladores solo llaman aquí. Cada persona es un envío independiente (si uno falla, los demás siguen) y no se duplica nada si se reintenta.
namespace App\Services\AdminMessages;

use App\Jobs\DeliverAdminMessage;
use App\Mail\AdminMessageMail;
use App\Models\AdminMessage;
use App\Models\AdminMessageRecipient;
use App\Models\User;
use App\Notifications\AdminMessageNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

final class AdminMessenger
{
    /** Grupos para el aviso masivo. Nunca incluye administradores ni correos sin verificar. */
    public const AUDIENCES = ['all' => 'Todos (médicos, centros médicos y pacientes)', 'doctor' => 'Médicos', 'clinic' => 'Centros médicos', 'patient' => 'Pacientes'];

    public function audienceQuery(string $audience): Builder
    {
        $q = User::query()->where('role', '!=', 'admin')->whereNotNull('email_verified_at')->whereNotNull('email')->where('email', '!=', '');
        if (in_array($audience, ['doctor', 'clinic', 'patient'], true)) {
            $q->where('role', $audience);
        }

        return $q;
    }

    public function countFor(string $audience): int
    {
        return $this->audienceQuery($audience)->count();
    }

    /** Aviso a una sola persona. */
    public function sendToUser(User $admin, User $target, string $subject, string $body): AdminMessage
    {
        $recipientId = null;
        $message = DB::transaction(function () use ($admin, $target, $subject, $body, &$recipientId) {
            $m = AdminMessage::create(['admin_id' => $admin->id, 'audience' => 'user', 'target_user_id' => $target->id, 'subject' => $subject, 'body' => $body, 'total' => 1]);
            $recipientId = AdminMessageRecipient::create(['admin_message_id' => $m->id, 'user_id' => $target->id])->id;

            return $m;
        });

        DeliverAdminMessage::dispatch($recipientId);

        return $message;
    }

    /** Aviso a un grupo: se reparte en envíos individuales y se escalona según el ritmo configurado (por minuto). */
    public function sendBulk(User $admin, string $audience, string $subject, string $body): AdminMessage
    {
        if (! array_key_exists($audience, self::AUDIENCES)) {
            throw new \InvalidArgumentException('Grupo no válido');
        }

        $message = AdminMessage::create(['admin_id' => $admin->id, 'audience' => $audience, 'subject' => $subject, 'body' => $body, 'total' => 0]);
        $perMinute = AdminMessageSettings::perMinute();
        $n = 0;

        $this->audienceQuery($audience)->select("users.id")->chunkById(500, function ($users) use ($message, $perMinute, &$n) {
            $ids = $users->pluck('id')->all();
            $now = now();
            DB::table('admin_message_recipients')->insertOrIgnore(array_map(fn ($id) => ['admin_message_id' => $message->id, 'user_id' => $id, 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now], $ids));
            $map = AdminMessageRecipient::where('admin_message_id', $message->id)->whereIn('user_id', $ids)->pluck('id', 'user_id');
            foreach ($ids as $id) {
                if (! isset($map[$id])) {
                    continue;
                }
                DeliverAdminMessage::dispatch((int) $map[$id])->delay(now()->addSeconds(intdiv($n * 60, $perMinute)));
                $n++;
            }
        }, 'users.id', 'id');

        $message->update(['total' => $n]);

        return $message;
    }

    /** Entrega a una persona: notificación en su cuenta + correo. Si se reintenta, solo repite lo que faltó. Lanza el error para que la cola reintente. */
    public function deliver(AdminMessageRecipient $r): void
    {
        $r->refresh();
        if ($r->status === 'sent') {
            return;
        }

        $message = $r->message;
        $user = $r->user;
        if (! $message || ! $user || ! filter_var((string) $user->email, FILTER_VALIDATE_EMAIL)) {
            $this->markFailed($r, 'sin_correo_valido');

            return;
        }

        if (! $r->notified_at) {
            $user->notify(new AdminMessageNotification((int) $message->id, (string) $message->subject, (string) $message->body));
            $r->forceFill(['notified_at' => now()])->save();
        }

        if (! $r->mailed_at) {
            Mail::to($user->email)->send(new AdminMessageMail((string) $message->subject, (string) $message->body, (string) $user->name));
            $r->forceFill(['mailed_at' => now()])->save();
        }

        $r->forceFill(['status' => 'sent', 'error' => null, 'sent_at' => now()])->save();
        AdminMessage::where('id', $message->id)->increment('sent_count');
    }

    /** Se llama cuando la cola agotó los reintentos. Guarda solo el tipo de error. */
    public function markFailed(AdminMessageRecipient $r, string $error): void
    {
        $r->refresh();
        if (in_array($r->status, ['sent', 'failed'], true)) {
            return;
        }
        $r->forceFill(['status' => 'failed', 'error' => mb_substr($error, 0, 120)])->save();
        AdminMessage::where('id', $r->admin_message_id)->increment('failed_count');
    }
}
