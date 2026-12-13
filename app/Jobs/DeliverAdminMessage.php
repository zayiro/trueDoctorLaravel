<?php

namespace App\Jobs;

use App\Models\AdminMessageRecipient;
use App\Services\AdminMessages\AdminMessenger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Un envío (correo + notificación) a una persona. Hasta 3 intentos; si no se logra queda marcado como fallido en el historial. */
class DeliverAdminMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $recipientId)
    {
    }

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(AdminMessenger $messenger): void
    {
        $recipient = AdminMessageRecipient::find($this->recipientId);
        if ($recipient) {
            $messenger->deliver($recipient);
        }
    }

    public function failed(\Throwable $e): void
    {
        $recipient = AdminMessageRecipient::find($this->recipientId);
        if ($recipient) {
            app(AdminMessenger::class)->markFailed($recipient, class_basename($e));
        }
    }
}
