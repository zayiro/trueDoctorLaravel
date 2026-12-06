<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Video\VideoProviders;
use App\Services\Video\VideoRoomService;
use Illuminate\Http\Request;

/**
 * Avisos (webhooks) de los proveedores de videollamada: /api/webhooks/video/{provider}.
 * Cada proveedor verifica y traduce su propio aviso; el servicio aplica el resultado a la cita.
 */
class VideoWebhookController extends Controller
{
    public function handle(Request $request, string $provider, VideoProviders $providers, VideoRoomService $rooms)
    {
        $adapter = $providers->get($provider);

        if (!$adapter) {
            return response()->json(['status' => 'not_found'], 404);
        }

        $result = $adapter->webhook($request);

        if (!empty($result['event'])) {
            $rooms->onProviderEvent($adapter->key(), $result['event']);
        }

        return response()->json($result['body'], $result['status']);
    }
}
