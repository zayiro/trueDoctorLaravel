<?php

declare(strict_types=1);

namespace App\Services\Exams;

use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\PdfToImage\Enums\OutputFormat;
use Spatie\PdfToImage\Pdf;

/**
 * Convierte archivos de un examen (PDF o imagen, ya guardados en el disco privado) en las imágenes que se envían a la IA.
 * Lo usan el análisis de pago de /medical-analysis y la lectura de los archivos del perfil del paciente.
 */
final class ExamImageReader
{
    public const DISK = 'private';

    /** Máximo de imágenes por análisis: más allá se descartan. */
    public const MAX_IMAGES = 40;

    /** Decimación por defecto (cada N-ésima página/imagen) si el panel no define otra. */
    private const DEFAULT_DECIMATION = [
        'ct' => 3,
        'mri' => 3,
        'xray' => 1,
        'ultrasound' => 1,
        'mammography' => 1,
        'dicom' => 1,
        'lab' => 2,
        'document' => 1,   // archivos adjuntos del paciente: se leen todas las páginas (hasta el tope)
    ];

    /**
     * Procesar archivos en imágenes para IA. Las imágenes temporales de PDF se borran siempre.
     *
     * @param  string[]  $filePaths  rutas dentro del disco privado
     * @param  string    $label      cómo se nombra en los logs (p. ej. «Análisis #12»)
     * @return array<int, array{base64:string, mime:string}>
     */
    public function fromPaths(array $filePaths, string $examType, string $label = 'Examen'): array
    {
        $images = [];
        $tempFilesToCleanup = [];
        $decimationFactor = $this->decimationFor($examType);

        try {
            foreach ($filePaths as $index => $path) {
                $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

                if ($extension === 'pdf') {
                    $filePath = Storage::disk(self::DISK)->path($path);
                    $images = array_merge($images, $this->convertPdfToImages($filePath, (int) $index, $label, $tempFilesToCleanup, $decimationFactor));
                } else {
                    try {
                        $content = Storage::disk(self::DISK)->get($path);
                    } catch (\Throwable $e) {
                        // Un archivo que no se puede leer se omite (queda en el log) en vez de tumbar todo el análisis.
                        Log::warning("{$label}: no se pudo leer un archivo: " . class_basename($e));
                        $content = null;
                    }

                    if (!empty($content)) {
                        $images[] = [
                            'base64' => base64_encode($content),
                            'mime' => $this->mimeFor($extension),
                        ];
                    }
                }
            }
        } finally {
            foreach ($tempFilesToCleanup as $tempFile) {
                @unlink($tempFile);
            }
        }

        return $images;
    }

    /** Convertir PDF a imágenes */
    private function convertPdfToImages(string $filePath, int $index, string $label, array &$tempFilesToCleanup, int $decimationFactor = 1): array
    {
        $images = [];

        try {
            $pdf = new Pdf($filePath);
            $totalPages = $pdf->pageCount();

            Log::info("{$label}: PDF tiene {$totalPages} página(s), decimación: {$decimationFactor}");

            for ($page = 1; $page <= $totalPages; $page++) {
                if (($page - 1) % $decimationFactor !== 0) {
                    continue;
                }

                $tempImagePath = storage_path('app/temp/med_' . uniqid() . '_doc' . $index . '_p' . $page . '.jpg');

                if (!is_dir(dirname($tempImagePath))) {
                    mkdir(dirname($tempImagePath), 0755, true);
                }

                try {
                    $savedPaths = $pdf->selectPage($page)
                        ->format(OutputFormat::Jpg)
                        ->quality(90)
                        ->save($tempImagePath);

                    $savedPath = $savedPaths[0] ?? null;

                    if ($savedPath && file_exists($savedPath) && filesize($savedPath) > 0) {
                        $images[] = [
                            'base64' => base64_encode(file_get_contents($savedPath)),
                            'mime' => 'image/jpeg',
                        ];
                        $tempFilesToCleanup[] = $savedPath;
                    }
                } catch (\Throwable $e) {
                    Log::error("{$label}: fallo página {$page}: " . $e->getMessage());
                }
            }
        } catch (\Throwable $e) {
            Log::error("{$label}: error procesando PDF: " . $e->getMessage());
        }

        return $images;
    }

    /** Factor de decimación: el del panel de configuración, o el valor por defecto del tipo. */
    public function decimationFor(string $examType): int
    {
        $stored = Setting::where('key', "{$examType}_auto_decimation")->value('value');

        $factor = $stored !== null
            ? (int) $stored
            : (self::DEFAULT_DECIMATION[$examType] ?? 2);

        return max(1, $factor);
    }

    /** Obtener MIME type según extensión */
    public function mimeFor(string $extension): string
    {
        return match (strtolower($extension)) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'dcm', 'dicom' => 'application/dicom',
            default => 'application/octet-stream'
        };
    }
}
