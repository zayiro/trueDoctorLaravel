<?php

namespace App\Jobs;

use App\Services\Video\VideoRoomService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Reintenta crear las salas de videollamada que fallaron. Toda la lógica vive en VideoRoomService::retryPending().
 */
class ProcessPendingZoomMeetings implements ShouldQueue
{
    use Queueable;

    public function handle(VideoRoomService $rooms): void
    {
        $rooms->retryPending();
    }
}
