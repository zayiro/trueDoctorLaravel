<?php

// publicaciones-base: validación y guardado de fotos y videos subidos. Única fuente: la usan la galería y las publicaciones.
namespace App\Services\Media;

use App\Support\MediaSpecs;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

final class MediaUploadService
{
    /**
     * Revisa los archivos subidos. El tipo se lee del contenido real, no de la extensión.
     * No guarda nada: devuelve los errores (todo o nada lo decide quien llama), lo que se guardaría y cuántos son video.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array{errors: string[], plan: array<int, array{0: UploadedFile, 1: string, 2: string, 3: string}>, videos: int}
     */
    public function inspect(array $files, ?\App\Models\Plan $ownerPlan = null): array
    {
        if (count($files) > MediaSpecs::maxPerUpload()) {
            return [
                'errors' => ['Puedes subir hasta ' . MediaSpecs::maxPerUpload() . ' archivos a la vez.'],
                'plan'   => [],
                'videos' => 0,
            ];
        }

        $errors = [];
        $plan   = [];
        $videos = 0;

        foreach ($files as $file) {
            $name = e((string) $file->getClientOriginalName());

            if (! $file->isValid()) {
                $errors[] = "«{$name}» no se pudo subir: supera el tamaño que acepta el servidor.";
                continue;
            }

            $mime = (string) $file->getMimeType();
            $ext  = strtolower((string) $file->getClientOriginalExtension());
            $size = (int) $file->getSize();

            if (in_array($mime, MediaSpecs::IMAGE_MIMES, true)) {
                if ($size > MediaSpecs::imageMaxBytes($ownerPlan)) {
                    $errors[] = "«{$name}» pesa demasiado: las fotos pueden ser de hasta " . MediaSpecs::mb(MediaSpecs::imageMaxBytes($ownerPlan)) . '.';
                    continue;
                }
                $plan[] = [$file, 'image', $mime, $ext];
            } elseif (in_array($mime, MediaSpecs::VIDEO_MIMES, true) && in_array($ext, MediaSpecs::VIDEO_EXTENSIONS, true)) {
                if ($size > MediaSpecs::videoMaxBytes($ownerPlan)) {
                    $errors[] = "«{$name}» pesa demasiado: los videos pueden ser de hasta " . MediaSpecs::mb(MediaSpecs::videoMaxBytes($ownerPlan)) . '.';
                    continue;
                }
                $videos++;
                $plan[] = [$file, 'video', $mime, $ext];
            } else {
                $errors[] = "«{$name}» no es un formato permitido. Usa fotos JPG, PNG o WEBP, o videos MP4 o WebM.";
            }
        }

        return ['errors' => $errors, 'plan' => $plan, 'videos' => $videos];
    }

    /**
     * Guarda en el disco público lo que devolvió inspect(). Devuelve, por la posición original,
     * path, type, mime y size de cada archivo guardado (el que no se pudo guardar se omite).
     *
     * @param  array<int, array{0: UploadedFile, 1: string, 2: string, 3: string}>  $plan
     * @return array<int, array{path: string, type: string, mime: string, size: int}>
     */
    public function store(array $plan, string $dir): array
    {
        $stored = [];

        foreach ($plan as $i => [$file, $type, $mime, $ext]) {
            $size = (int) $file->getSize();
            $path = $type === 'video'
                ? $file->storeAs($dir, (string) Str::uuid() . '.' . $ext, 'public')
                : $file->store($dir, 'public');

            if (! $path) {
                continue;
            }

            $stored[$i] = ['path' => $path, 'type' => $type, 'mime' => $mime, 'size' => $size];
        }

        return $stored;
    }
}
