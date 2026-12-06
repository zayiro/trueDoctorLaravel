<?php

namespace App\Support;

// galeria-video: topes de la galería según el plan. Formatos y pesos de archivo: App\Support\MediaSpecs.
final class GalleryLimits
{
    /** Valor de respaldo (config) cuando el plan no tiene el tope cargado: de pago 20, gratis 5. */
    public static function planMax(bool $paid): int
    {
        return max(0, (int) config($paid ? 'gallery.paid_max_files' : 'gallery.free_max_files', $paid ? 20 : 5));
    }

    /** Total de archivos (fotos o videos) de un plan: lo que dice plans.max_gallery_files; si está vacío, el respaldo. */
    public static function planFiles($plan): int
    {
        if ($plan && $plan->max_gallery_files !== null) {
            return max(0, (int) $plan->max_gallery_files);
        }

        return self::planMax((bool) ($plan && (float) $plan->price > 0));
    }

    /** Videos permitidos por un plan: plans.max_gallery_videos; si está vacío, el respaldo. */
    public static function planVideos($plan): int
    {
        if ($plan && $plan->max_gallery_videos !== null) {
            return max(0, (int) $plan->max_gallery_videos);
        }

        return self::maxVideos();
    }

    public static function planOf($owner)
    {
        try {
            return $owner->plan;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function maxFilesFor($owner): int
    {
        return self::planFiles(self::planOf($owner));
    }

    public static function maxVideosFor($owner): int
    {
        return self::planVideos(self::planOf($owner));
    }

    /** Plan de pago = el plan del médico o de la clínica tiene precio mayor que 0. Sin plan = gratis. */
    public static function ownerIsPaid($owner): bool
    {
        $plan = self::planOf($owner);

        return (bool) ($plan && (float) $plan->price > 0);
    }

    public static function maxVideos(): int
    {
        return max(0, (int) config('gallery.max_videos', 2));
    }

    /**
     * Revisa lo que se quiere subir contra el plan. Devuelve los avisos en español (vacío = se puede subir).
     *
     * @param int $newFiles       archivos válidos que llegan (fotos y videos)
     * @param int $newVideos      cuántos de ellos son videos
     * @param int $existingVideos videos que ya tiene la galería
     * @param int $currentFiles   archivos que ya tiene la galería
     * @return string[]
     */
    public static function check($owner, int $newFiles, int $newVideos, int $existingVideos, int $currentFiles): array
    {
        $errors = [];

        $maxVideos = self::maxVideosFor($owner);
        if ($newVideos > 0 && $existingVideos + $newVideos > $maxVideos) {
            $errors[] = $maxVideos === 0
                ? 'Tu plan no incluye videos en la galería.'
                : 'Tu plan permite hasta ' . $maxVideos . ' videos. Elimina alguno para subir otro.';
        }

        // Fotos y videos cuentan juntos (Esencial 5, plan de pago 20).
        $cap = self::maxFilesFor($owner);
        if ($newFiles > 0 && $currentFiles + $newFiles > $cap) {
            $errors[] = 'Tu plan permite hasta ' . $cap . ' archivos entre fotos y videos y ya tienes ' . $currentFiles . '.'
                . (self::ownerIsPaid($owner) ? ' Elimina alguno para subir otro.' : ' Elimina alguno o mejora tu plan para subir más.');
        }

        return $errors;
    }

    /** Datos para la pantalla de la galería (también los usa el JavaScript): especificaciones de archivo + topes del plan. */
    public static function forView($owner, int $existingVideos, int $current): array
    {
        return MediaSpecs::forView(self::planOf($owner)) + [
            'maxVideos'  => self::maxVideosFor($owner),
            'videoCount' => $existingVideos,
            'current'    => $current,
            'planMax'    => self::maxFilesFor($owner),
            'paid'       => self::ownerIsPaid($owner),
        ];
    }
}
