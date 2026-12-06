<?php

// publicaciones-base: quién puede publicar y la forma del contenido de una publicación.
namespace App\Support;

use App\Models\Doctor;

final class PublicationRules
{
    // Forma del contenido (no son topes de plan: los de plan están en la tabla plans).
    public const TITLE_MIN = 10;
    public const TITLE_MAX = 150;
    public const BODY_MIN = 150;
    public const BODY_MAX = 6000;
    public const CATEGORIES_MIN = 1;
    public const CATEGORIES_MAX = 3;
    public const CIE10_MAX = 3;
    public const PHOTOS_MAX = 6;          // fotos por publicación
    public const VIDEOS_MAX = 1;          // videos por publicación
    public const VIDEO_MAX_SECONDS = 90;  // el navegador lo mide antes de subir (el servidor no tiene ffprobe)

    /**
     * Forma de las fotos y videos de una publicación, con las cantidades que quedarán al guardar.
     *
     * @return string[]
     */
    public static function checkMedia(int $photos, int $videos, ?\App\Models\Plan $plan = null): array
    {
        $maxPhotos = PublicationLimits::maxPhotosPerPost($plan);
        $maxVideos = PublicationLimits::maxVideosPerPost($plan);
        $errors = [];
        if ($photos > $maxPhotos) {
            $errors[] = $maxPhotos === 0
                ? 'Tu plan no permite fotos en las publicaciones.'
                : 'Tu plan permite hasta ' . $maxPhotos . ($maxPhotos === 1 ? ' foto' : ' fotos') . ' por publicación.';
        }
        if ($videos > $maxVideos) {
            $errors[] = $maxVideos === 0
                ? 'Tu plan no permite videos en las publicaciones.'
                : 'Tu plan permite hasta ' . $maxVideos . ($maxVideos === 1 ? ' video' : ' videos') . ' por publicación.';
        }
        if ($videos > 0 && $photos === 0) {
            $errors[] = 'Si subes un video, agrega también una foto: será la portada.';
        }

        return $errors;
    }

    /**
     * ¿Puede este médico publicar? Cuenta aprobada y activa, y verificación profesional vigente:
     * ReTHUS donde aplica (Colombia); en los demás países, la revisión manual de documentos (cuenta aprobada).
     *
     * @return array{ok: bool, reason: ?string, action_url: ?string}
     */
    public static function eligibility(Doctor $doctor): array
    {
        if ($doctor->validation_status !== 'approved' || ! $doctor->active) {
            return ['ok' => false, 'reason' => 'Tu cuenta debe estar aprobada y activa para publicar.', 'action_url' => null];
        }

        if (! $doctor->usesRethus()) {
            return ['ok' => true, 'reason' => null, 'action_url' => null];
        }

        $state = $doctor->rethusState();
        if ($state === 'verified') {
            return ['ok' => true, 'reason' => null, 'action_url' => null];
        }

        $reason = match ($state) {
            'requested' => 'Tu verificación en ReTHUS está en revisión. Podrás publicar cuando quede verificada.',
            'expired'   => 'Tu verificación en ReTHUS venció. Solicítala de nuevo para volver a publicar.',
            'mismatch'  => 'No pudimos verificar tu registro en ReTHUS. Revisa tus datos y solicítala de nuevo para publicar.',
            default     => 'Para publicar necesitas tener tu registro verificado en ReTHUS.',
        };

        try {
            $url = route('partner.rethus.show');
        } catch (\Throwable) {
            $url = null;
        }

        return ['ok' => false, 'reason' => $reason, 'action_url' => $url];
    }
}
