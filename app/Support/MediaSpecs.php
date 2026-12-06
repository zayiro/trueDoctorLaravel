<?php

// publicaciones-base: reglas neutras de las fotos y videos que se suben (galería, publicaciones y lo que venga).
// Única fuente de formatos, pesos y límites de PHP. Los topes por plan NO están aquí: cada módulo tiene los suyos.
namespace App\Support;

final class MediaSpecs
{
    public const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    // Videos que el navegador reproduce directo (sin ffmpeg no se convierte nada).
    public const VIDEO_MIMES = ['video/mp4', 'video/webm', 'video/x-m4v', 'application/mp4'];
    public const VIDEO_EXTENSIONS = ['mp4', 'webm'];

    /** Lee un valor de php.ini ("32M", "512K"...) en bytes. 0 o -1 = sin tope. */
    public static function iniBytes(string $key): int
    {
        $v = trim((string) ini_get($key));
        if ($v === '') {
            return PHP_INT_MAX;
        }
        $n = (int) $v;
        if ($n <= 0) {
            return PHP_INT_MAX;
        }

        return match (strtolower(substr($v, -1))) {
            'g'     => $n * 1073741824,
            'm'     => $n * 1048576,
            'k'     => $n * 1024,
            default => $n,
        };
    }

    /** Archivos por subida. */
    public static function maxPerUpload(): int
    {
        return max(1, (int) config('media.max_per_upload', 10));
    }

    /** Peso máximo de una foto. Sale del plan (plans.max_image_mb); sin plan o sin dato, de config/media.php. El tope real es el MENOR entre eso y lo que acepta PHP. */
    public static function imageMaxBytes(?\App\Models\Plan $plan = null): int
    {
        $bytes = ($plan && $plan->max_image_mb !== null)
            ? max(1, (int) $plan->max_image_mb) * 1048576
            : max(1, (int) config('media.image_max_kb', 5120)) * 1024;

        return min($bytes, self::iniBytes('upload_max_filesize'));
    }

    /** Peso máximo de un video. Sale del plan (plans.max_video_mb); sin plan o sin dato, de config/media.php. El tope real es el MENOR entre eso y lo que acepta PHP. */
    public static function videoMaxBytes(?\App\Models\Plan $plan = null): int
    {
        $bytes = ($plan && $plan->max_video_mb !== null)
            ? max(1, (int) $plan->max_video_mb) * 1048576
            : max(1, (int) config('media.video_max_mb', 30)) * 1048576;

        return min($bytes, self::iniBytes('upload_max_filesize'));
    }

    /** Lo máximo, en MB, que el servidor acepta por archivo (upload_max_filesize). Es el techo de lo que un plan puede ofrecer. */
    public static function serverMaxMb(): int
    {
        return max(1, intdiv(min(self::iniBytes('upload_max_filesize'), 500 * 1048576), 1048576));
    }

    /** Tope de toda la petición (todas las fotos y videos de una subida), con 1 MB de margen. */
    public static function postMaxBytes(): int
    {
        $p = self::iniBytes('post_max_size');

        return $p === PHP_INT_MAX ? PHP_INT_MAX : max(1048576, $p - 1048576);
    }

    /** Especificaciones para las pantallas (también las usa el JavaScript para avisar antes de subir). */
    public static function forView(?\App\Models\Plan $plan = null): array
    {
        return [
            'imageMax'   => self::imageMaxBytes($plan),
            'videoMax'   => self::videoMaxBytes($plan),
            'postMax'    => self::postMaxBytes(),
            'perUpload'  => self::maxPerUpload(),
            'imageMimes' => self::IMAGE_MIMES,
            'videoMimes' => self::VIDEO_MIMES,
            'videoExts'  => self::VIDEO_EXTENSIONS,
        ];
    }

    public static function mb(int $bytes): string
    {
        $mb = $bytes / 1048576;

        return rtrim(rtrim(number_format($mb, $mb < 10 ? 1 : 0, ',', ''), '0'), ',') . ' MB';
    }
}
