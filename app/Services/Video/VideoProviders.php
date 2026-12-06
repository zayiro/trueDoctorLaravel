<?php

namespace App\Services\Video;

use App\Services\Video\Contracts\VideoProvider;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Catálogo de proveedores de videollamada (config/videoroom.php) y elección del activo (tabla video_provider_settings).
 */
class VideoProviders
{
    /** @var array<string, VideoProvider> */
    private array $instances = [];

    public function get(string $key): ?VideoProvider
    {
        if (isset($this->instances[$key])) {
            return $this->instances[$key];
        }

        $class = config("videoroom.providers.$key");

        return $class ? $this->instances[$key] = app($class) : null;
    }

    /** @return array<string, VideoProvider> */
    public function all(): array
    {
        foreach (array_keys((array) config('videoroom.providers', [])) as $key) {
            $this->get($key);
        }

        return $this->instances;
    }

    /** Proveedor que gestiona una sala ya creada (por el formato de su id). */
    public function forRoom(string $roomId): ?VideoProvider
    {
        if ($roomId === '') {
            return null;
        }

        foreach ($this->all() as $provider) {
            if ($provider->owns($roomId)) {
                return $provider;
            }
        }

        return null;
    }

    /**
     * Proveedor con el que se crean las salas nuevas. Si no está listo (faltan llaves), no hay respaldo:
     * la creación falla a la vista, el fallo queda registrado (RoomFailures) y se reintenta sola.
     */
    public function active(): VideoProvider
    {
        $key      = $this->configuredKey() ?? (string) config('videoroom.default');
        $provider = $this->get($key);

        if ($provider) {
            return $provider;
        }

        throw new RuntimeException("Proveedor de videollamada desconocido: {$key}");
    }

    private function configuredKey(): ?string
    {
        try {
            $key = DB::table('video_provider_settings')->value('provider');

            return is_string($key) && $key !== '' ? $key : null;
        } catch (Throwable) {
            return null;
        }
    }
}
