<?php

namespace App\Services\Video\Providers;

use App\Models\Appointment;
use App\Models\PatientHistory;
use App\Services\Video\Contracts\VideoProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

/**
 * Zoom Video SDK: la sala es una SESIÓN (sin anfitrión de Zoom ni licencia), así que no hay límite de consultas simultáneas.
 *
 * - Sesión: nombre «od-{cita}-{12 hex}» (el SDK la crea sola cuando entra la primera persona).
 * - Entrada: JWT HS256 firmado aquí (app_key, role_type 1/0, tpc, version, iat, exp, user_key, session_key).
 * - Avisos: app Video SDK aparte (Secret Token propio): CRC, firma x-zm-signature y eventos session.*.
 *
 * Documentación: developers.zoom.us/docs/video-sdk (auth, webhooks).
 */
class ZoomVideoSdkProvider implements VideoProvider
{
    public const PREFIX = 'od-';

    public function key(): string
    {
        return 'zoom_video_sdk';
    }

    public function owns(string $roomId): bool
    {
        return str_starts_with($roomId, self::PREFIX) && strlen($roomId) > strlen(self::PREFIX);
    }

    public function ready(): bool
    {
        return trim((string) config('videosdk.key')) !== ''
            && trim((string) config('videosdk.secret')) !== ''
            && view()->exists('appointments.partials.video-sdk-room');
    }

    public function createRoom(array $request): ?array
    {
        if (empty($request['appointment_id'])) {
            throw new InvalidArgumentException('Se necesita el id de la cita para crear la sala.');
        }

        // Falla pronto y claro si faltan las llaves, en vez de dejar una sala que luego nadie puede abrir
        $this->credentials();

        return $this->roomData(self::PREFIX . (int) $request['appointment_id'] . '-' . bin2hex(random_bytes(6)));
    }

    public function updateRoom(string $roomId, array $request): ?array
    {
        // La sesión no depende de la hora: reagendar no cambia nada
        return ['action' => 'updated', 'room_id' => $roomId];
    }

    public function endRoom(string $roomId): bool
    {
        // La sesión termina cuando el anfitrión sale con «terminar para todos» (lo hace la sala en el navegador) o cuando sale el último
        return true;
    }

    public function deleteRoom(string $roomId): bool
    {
        return true; // no existe nada creado en Zoom que borrar
    }

    public function completesWhenHostEnds(): bool
    {
        return true;
    }

    public function appointmentIdFromRoom(string $roomId): ?int
    {
        return preg_match('/^od-(\d+)-[A-Za-z0-9]+$/', $roomId, $m) ? (int) $m[1] : null;
    }

    /** Datos de la sala: el enlace es la sala de OpenDoctor (no un enlace de Zoom). */
    public function roomData(string $roomId): array
    {
        $appointmentId = $this->appointmentIdFromRoom($roomId);
        $url = $appointmentId ? route('appointments.room', ['appointment' => $appointmentId]) : '';

        return ['room_id' => $roomId, 'password' => '', 'url_patient' => $url, 'url_partner' => $url];
    }

    public function entry(Appointment $appointment, $user, bool $isHost): array
    {
        $session = (string) $appointment->zoom_meeting_id;
        $role    = $isHost ? 1 : 0;

        // El token solo se entrega al anfitrión, o al paciente cuando el doctor ya inició (el paciente espera sin token)
        $token = ($isHost || $appointment->zoom_started)
            ? $this->jwt($session, $role, (int) $user->id, (int) $appointment->id)
            : null;

        return [
            'meetingId'   => $session,
            // zoom-limpio: sin password, firma, sdkKey ni ZAK (eso era de las reuniones clásicas)
            'userRole'    => $role,
            'zoomStarted' => $appointment->zoom_started,
            'videoSdk'    => [
                'sessionName' => $session,
                'token'       => $token,
                'userName'    => (string) ($user->name ?? 'Participante'),
                'isHost'      => $isHost,
                'role'        => $role,
            ],
        ];
    }

    /**
     * JWT de ingreso (HS256). exp entre 1800 s y 48 h; user_key/session_key (máx. 36) llegan luego en los webhooks.
     */
    public function jwt(string $sessionName, int $role, ?int $userId = null, ?int $appointmentId = null): string
    {
        [$key, $secret] = $this->credentials();

        if (strlen($sessionName) > 200) {
            throw new InvalidArgumentException('El nombre de la sesión supera los 200 caracteres.');
        }

        $ttl = max(1800, min((int) config('videosdk.token_ttl', 14400), 172800 - 60));
        $iat = time() - 30; // margen por diferencias de reloj con Zoom

        $payload = [
            'app_key'   => $key,
            'role_type' => $role === 1 ? 1 : 0,
            'tpc'       => $sessionName,
            'version'   => 1,
            'iat'       => $iat,
            'exp'       => $iat + $ttl,
        ];
        if ($userId) {
            $payload['user_key'] = substr('u' . $userId, 0, 36);
        }
        if ($appointmentId) {
            $payload['session_key'] = substr('a' . $appointmentId, 0, 36);
        }

        $b64  = fn (string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $head = $b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body = $b64(json_encode($payload));
        $sig  = $b64(hash_hmac('sha256', "$head.$body", $secret, true));

        return "$head.$body.$sig";
    }

    public function webhook(Request $request): array
    {
        if ($request->isMethod('get')) {
            return $this->reply(200, [
                'status'  => 'online',
                'message' => 'El endpoint de videollamadas de OpenDoctor está activo. Solo se permiten peticiones POST de Zoom.',
            ]);
        }

        $secret = (string) config('videosdk.webhook_secret_token');

        // Validación CRC que Zoom pide al registrar el endpoint: encryptedToken = HMAC_SHA256(plainToken, secret)
        if ($request->input('event') === 'endpoint.url_validation') {
            $plain = (string) $request->input('payload.plainToken', '');

            if ($plain === '' || $secret === '') {
                return $this->reply(401, ['status' => 'unauthorized']);
            }

            return $this->reply(200, ['plainToken' => $plain, 'encryptedToken' => hash_hmac('sha256', $plain, $secret)]);
        }

        if (!$this->validSignature($request, $secret)) {
            Log::warning('ZoomVideoSdkProvider: aviso rechazado por firma inválida o ausente.', ['ip' => $request->ip()]);

            return $this->reply(401, ['status' => 'unauthorized']);
        }

        $type = match ((string) $request->input('event')) {
            'session.started', 'session.user_joined' => 'started',
            'session.ended'                          => 'ended',
            default                                  => null,
        };

        if (!$type) {
            return $this->reply(200, ['status' => 'ignored']);
        }

        // Zoom a veces envía session.ended sin el nombre de la sesión: entonces no hay sala identificable
        $name = $request->input('payload.object.session_name');

        return $this->reply(200, ['status' => 'success'], ['type' => $type, 'room_id' => is_string($name) ? $name : null]);
    }

    /** x-zm-signature = "v0=" . HMAC_SHA256("v0:{timestamp}:{cuerpo crudo}"); el timestamp no puede alejarse más de 5 min. */
    private function validSignature(Request $request, string $secret): bool
    {
        $timestamp = (string) $request->header('x-zm-request-timestamp', '');
        $signature = (string) $request->header('x-zm-signature', '');

        if ($secret === '' || $timestamp === '' || $signature === '' || !ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        return hash_equals('v0=' . hash_hmac('sha256', "v0:{$timestamp}:" . $request->getContent(), $secret), $signature);
    }

    private function reply(int $status, array $body, ?array $event = null): array
    {
        return ['status' => $status, 'body' => $body, 'event' => $event];
    }

    /** @return array{0:string,1:string} */
    private function credentials(): array
    {
        $key    = trim((string) config('videosdk.key'));
        $secret = trim((string) config('videosdk.secret'));

        if ($key === '' || $secret === '') {
            throw new RuntimeException('Faltan las credenciales del Zoom Video SDK (ZOOM_VIDEO_SDK_KEY / ZOOM_VIDEO_SDK_SECRET).');
        }

        return [$key, $secret];
    }
}
