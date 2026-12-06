<?php

// publicaciones-base: topes de publicaciones por plan (tabla plans) y cuánto lleva el médico este mes.
namespace App\Support;

use App\Models\Doctor;
use App\Models\GalleryImage;
use App\Models\Plan;
use App\Models\Publication;
use Carbon\Carbon;

final class PublicationLimits
{
    /**
     * Plan del médico. Si no tiene uno propio (médico institucional) se usa el plan de médico activo más barato,
     * para que el tope siempre salga de la tabla plans y nunca del código.
     */
    public static function planFor(Doctor $doctor): ?Plan
    {
        try {
            $plan = $doctor->plan;
        } catch (\Throwable) {
            $plan = null;
        }

        return $plan ?: Plan::query()->where('applicable_role', 'doctor')->where('active', true)->orderBy('price')->first();
    }

    public static function maxPublications(?Plan $plan): int
    {
        return $plan ? max(0, (int) $plan->max_publications_per_month) : 0;
    }

    public static function maxVideos(?Plan $plan): int
    {
        return $plan ? max(0, (int) $plan->max_publication_videos_per_month) : 0;
    }

    /** Fotos por publicación que permite el plan (tabla plans). Sin plan se usan los valores de arranque de PublicationRules. */
    public static function maxPhotosPerPost(?Plan $plan): int
    {
        return max(0, (int) ($plan?->max_photos_per_publication ?? PublicationRules::PHOTOS_MAX));
    }

    /** Videos por publicación que permite el plan (tabla plans). */
    public static function maxVideosPerPost(?Plan $plan): int
    {
        return max(0, (int) ($plan?->max_videos_per_publication ?? PublicationRules::VIDEOS_MAX));
    }

    /** Duración máxima de un video, en segundos, según el plan (tabla plans). */
    public static function maxVideoSeconds(?Plan $plan): int
    {
        return max(1, (int) ($plan?->max_video_seconds ?? PublicationRules::VIDEO_MAX_SECONDS));
    }

    /** Inicio del mes calendario (zona del negocio) expresado en la zona de la base de datos. */
    public static function monthStart(): Carbon
    {
        return Carbon::now(Tz::business())->startOfMonth()->setTimezone((string) config('app.timezone'));
    }

    /** Lo que lleva este mes. Una publicación rechazada no cuenta (devuelve el cupo). Los videos cuentan por la fecha en que se subieron. */
    public static function usedThisMonth(Doctor $doctor): array
    {
        $start = self::monthStart();
        $mine  = Publication::query()->where('doctor_id', $doctor->id)->where('status', '!=', Publication::STATUS_REJECTED);

        return [
            'publications' => (clone $mine)->where('created_at', '>=', $start)->count(),
            'videos'       => GalleryImage::query()
                ->where('galleryable_type', Publication::class)
                ->whereIn('galleryable_id', (clone $mine)->select('id'))
                ->where('type', 'video')
                ->where('created_at', '>=', $start)
                ->count(),
        ];
    }

    /**
     * Errores (en español) de crear $newPublications publicaciones con $newVideos videos nuevos.
     *
     * @return string[]
     */
    public static function check(Doctor $doctor, int $newPublications, int $newVideos): array
    {
        $plan = self::planFor($doctor);
        $used = self::usedThisMonth($doctor);
        $errors = [];

        $maxP = self::maxPublications($plan);
        if ($newPublications > 0 && $used['publications'] + $newPublications > $maxP) {
            $errors[] = $maxP === 0
                ? 'Tu plan no incluye publicaciones.'
                : 'Tu plan permite hasta ' . $maxP . ' publicaciones al mes y ya llevas ' . $used['publications']
                    . '. Podrás publicar de nuevo el ' . self::monthStart()->copy()->addMonth()->locale('es')->translatedFormat('j \d\e F') . '.';
        }

        $maxV = self::maxVideos($plan);
        if ($newVideos > 0 && $used['videos'] + $newVideos > $maxV) {
            $errors[] = $maxV === 0
                ? 'Tu plan no incluye videos en las publicaciones.'
                : 'Tu plan permite hasta ' . $maxV . ' videos al mes y ya llevas ' . $used['videos'] . '.';
        }

        return $errors;
    }

    /** Datos para la pantalla (también los usa el JavaScript para avisar antes de subir). */
    public static function forView(Doctor $doctor): array
    {
        $plan = self::planFor($doctor);
        $used = self::usedThisMonth($doctor);

        return [
            'maxPublications'  => self::maxPublications($plan),
            'usedPublications' => $used['publications'],
            'maxVideos'        => self::maxVideos($plan),
            'usedVideos'       => $used['videos'],
            'maxPhotos'        => self::maxPhotosPerPost($plan),
            'maxVideosPerPost' => self::maxVideosPerPost($plan),
            'videoSeconds'     => self::maxVideoSeconds($plan),
            'imageMax'         => MediaSpecs::imageMaxBytes($plan),
            'videoMax'         => MediaSpecs::videoMaxBytes($plan),
            'postMax'          => MediaSpecs::postMaxBytes(),
            'imageMimes'       => MediaSpecs::IMAGE_MIMES,
            'videoMimes'       => MediaSpecs::VIDEO_MIMES,
            'videoExts'        => MediaSpecs::VIDEO_EXTENSIONS,
        ];
    }
}
