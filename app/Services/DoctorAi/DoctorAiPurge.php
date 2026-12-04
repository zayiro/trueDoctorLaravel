<?php

namespace App\Services\DoctorAi;

use App\Models\DoctorAiChat;
use App\Models\DoctorAiMessage;

/** chatmed: borra el CONTENIDO de los chats cuya cita ya terminó (más el margen). Los contadores se conservan. */
class DoctorAiPurge
{
    public function run(?\DateTimeInterface $now = null): int
    {
        $now = $now ?? now();
        $count = 0;

        DoctorAiChat::query()
            ->whereNull('purged_at')
            ->whereNotNull('purge_at')
            ->where('purge_at', '<=', $now)
            ->orderBy('id')
            ->chunkById(100, function ($chats) use (&$count, $now) {
                foreach ($chats as $chat) {
                    DoctorAiMessage::query()->where('doctor_ai_chat_id', $chat->id)->delete();
                    $chat->forceFill(['purged_at' => $now])->save();
                    $count++;
                }
            });

        return $count;
    }
}
