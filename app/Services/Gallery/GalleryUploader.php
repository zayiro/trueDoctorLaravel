<?php

// publicaciones-base: reglas y guardado de la galería (fotos y videos de la sede). GalleryController solo lo llama.
namespace App\Services\Gallery;

use App\Models\GalleryImage;
use App\Services\Media\MediaUploadService;
use App\Support\GalleryLimits;
use Illuminate\Support\Facades\Auth;

final class GalleryUploader
{
    public function __construct(private readonly MediaUploadService $media)
    {
    }

    /**
     * Sube fotos y videos del dueño (médico o clínica). Todo o nada: si un archivo no cumple, no se guarda ninguno.
     *
     * @return array{errors: string[], saved: int}
     */
    public function upload($owner, array $files): array
    {
        $inspected = $this->media->inspect($files, GalleryLimits::planOf($owner));

        $errors = array_merge(
            $inspected['errors'],
            GalleryLimits::check($owner, count($inspected['plan']), $inspected['videos'], $this->videoCount($owner), (int) $owner->gallery()->count())
        );

        if ($errors) {
            return ['errors' => $errors, 'saved' => 0];
        }

        $userId    = (int) ($owner->user_id ?: Auth::id());
        $lastOrder = (int) ($owner->gallery()->max('order') ?? 0);
        $saved     = 0;

        foreach ($this->media->store($inspected['plan'], 'gallery/' . $userId) as $i => $m) {
            GalleryImage::create([
                'galleryable_id'   => $owner->id,
                'galleryable_type' => get_class($owner),
                'path'             => $m['path'],
                'type'             => $m['type'],
                'mime'             => $m['mime'],
                'size'             => $m['size'],
                'caption'          => null,
                'order'            => min(255, $lastOrder + $i + 1),
            ]);
            $saved++;
        }

        return ['errors' => [], 'saved' => $saved];
    }

    /** Datos para la pantalla de la galería: especificaciones de archivos y topes del plan. */
    public function viewData($owner, int $current): array
    {
        return GalleryLimits::forView($owner, $this->videoCount($owner), $current);
    }

    public function videoCount($owner): int
    {
        return GalleryImage::where('galleryable_id', $owner->id)
            ->where('galleryable_type', get_class($owner))
            ->where('type', 'video')
            ->count();
    }
}
