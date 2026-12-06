<?php

declare(strict_types=1);

namespace App\Services\AI;

use Illuminate\Support\Facades\Storage;

/**
 * Único lugar que sabe dónde vive el audio temporal del escriba (disco, carpeta) y cuánto tiempo puede quedar huérfano.
 * El audio se borra siempre al terminar el job; esto es la red de seguridad para cuando el proceso murió a medias.
 */
final class ScribeAudioStorage
{
    public const DISK = 'local';
    public const DIR = 'ai-scribe-tmp';
    public const MAX_AGE_SECONDS = 7200; // 2 horas: mucho más que el job más largo (9 min)

    public static function pathFor(string $jobToken, string $extension): string
    {
        return self::DIR . '/' . $jobToken . '.' . ltrim($extension, '.');
    }

    /** @return string[] archivos con más de MAX_AGE_SECONDS */
    public static function stale(): array
    {
        $disk = Storage::disk(self::DISK);
        $limit = time() - self::MAX_AGE_SECONDS;
        $out = [];
        foreach ($disk->files(self::DIR) as $file) {
            if ($disk->lastModified($file) <= $limit) {
                $out[] = $file;
            }
        }

        return $out;
    }

    /** @return array{found:int, deleted:int} */
    public static function purge(bool $dryRun = false): array
    {
        $files = self::stale();
        $deleted = 0;
        if (! $dryRun) {
            $disk = Storage::disk(self::DISK);
            foreach ($files as $file) {
                if ($disk->delete($file)) {
                    $deleted++;
                }
            }
        }

        return ['found' => count($files), 'deleted' => $deleted];
    }
}
