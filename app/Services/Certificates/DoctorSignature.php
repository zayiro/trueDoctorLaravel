<?php

namespace App\Services\Certificates;

use App\Models\Doctor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Firma electrónica (imagen) del médico.
 *
 * - Se guarda como PNG en el disco privado, nunca en una carpeta pública.
 * - Cada firma nueva queda con su huella SHA-256 en el nombre del archivo; las anteriores no se borran.
 * - Acepta un dibujo (data URL PNG) o una imagen PNG/JPG. Se vuelve a codificar como PNG (limpia metadatos).
 * - Los certificados guardan la huella de la firma con la que se emitieron.
 *
 * No toca Zoom, pagos ni la historia clínica.
 */
class DoctorSignature
{
    public const DIRECTORY = 'signatures/doctors';
    public const MAX_BYTES = 1500000;
    public const MAX_W = 700;
    public const MAX_H = 260;

    public function disk()
    {
        return Storage::disk((string) config('certificates.signature_disk', config('certificates.disk', 'private')));
    }

    /** ¿Tiene firma cargada y el archivo existe? */
    public function has(?Doctor $doctor): bool
    {
        if (!$doctor || blank($doctor->signature_path)) {
            return false;
        }

        try {
            return $this->disk()->exists((string) $doctor->signature_path);
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /**
     * Guarda la firma del doctor. Recibe un dibujo (data URL) o un archivo subido.
     *
     * @return array{hash: string, path: string}
     * @throws \InvalidArgumentException con un mensaje listo para mostrar
     */
    public function store(Doctor $doctor, ?string $dataUrl, ?UploadedFile $file = null): array
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagepng')) {
            throw new \RuntimeException('La extensión GD de PHP no está disponible.');
        }

        $raw = null;

        if ($file !== null && $file->isValid()) {
            $raw = (string) file_get_contents($file->getRealPath());
        } elseif ($dataUrl !== null && $dataUrl !== '') {
            if (!preg_match('#^data:image/(?:png|jpeg);base64,([A-Za-z0-9+/=\r\n]+)$#', $dataUrl, $m)) {
                throw new \InvalidArgumentException('No pudimos leer tu firma. Dibújala de nuevo o sube una imagen PNG o JPG.');
            }
            $raw = base64_decode($m[1], true);
        }

        if (!is_string($raw) || $raw === '') {
            throw new \InvalidArgumentException('Dibuja tu firma o sube una imagen PNG o JPG.');
        }

        if (strlen($raw) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('La imagen de la firma es muy pesada (máximo 1 MB).');
        }

        $info = @getimagesizefromstring($raw);

        if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            throw new \InvalidArgumentException('La firma debe ser una imagen PNG o JPG.');
        }

        [$w, $h] = [(int) $info[0], (int) $info[1]];

        if ($w < 60 || $h < 30 || $w > 5000 || $h > 5000) {
            throw new \InvalidArgumentException('La imagen de la firma tiene un tamaño no válido. Usa una imagen de al menos 60 × 30 píxeles.');
        }

        $src = @imagecreatefromstring($raw);

        if (!$src) {
            throw new \InvalidArgumentException('No pudimos leer la imagen de tu firma. Prueba con otra.');
        }

        $scale = min(1, self::MAX_W / $w, self::MAX_H / $h);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefilledrectangle($dst, 0, 0, $nw, $nh, imagecolorallocatealpha($dst, 255, 255, 255, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        // Un JPG no tiene transparencia: el fondo blanco se vuelve transparente para que no salga un recuadro en el PDF.
        if ($info[2] === IMAGETYPE_JPEG) {
            $clear = imagecolorallocatealpha($dst, 255, 255, 255, 127);
            for ($y = 0; $y < $nh; $y++) {
                for ($x = 0; $x < $nw; $x++) {
                    $c = imagecolorat($dst, $x, $y);
                    if ((($c >> 16) & 255) > 235 && (($c >> 8) & 255) > 235 && ($c & 255) > 235) {
                        imagesetpixel($dst, $x, $y, $clear);
                    }
                }
            }
        }

        if ($this->inkPixels($dst, $nw, $nh) < 25) {
            throw new \InvalidArgumentException('La firma está en blanco o es muy tenue. Dibújala de nuevo con trazo más marcado.');
        }

        ob_start();
        imagepng($dst, null, 6);
        $png = (string) ob_get_clean();

        if ($png === '') {
            throw new \RuntimeException('No pudimos procesar la imagen de la firma.');
        }

        $hash = hash('sha256', $png);
        $path = self::DIRECTORY . '/' . $doctor->id . '/' . $hash . '.png';

        $this->disk()->put($path, $png);

        $doctor->forceFill([
            'signature_path'       => $path,
            'signature_hash'       => $hash,
            'signature_updated_at' => now(),
        ])->save();

        return ['hash' => $hash, 'path' => $path];
    }

    /** Respuesta con la imagen actual (solo para el dueño, sin caché). */
    public function response(Doctor $doctor)
    {
        return $this->disk()->response((string) $doctor->signature_path, 'firma.png', [
            'Content-Type'  => 'image/png',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * La firma como data URI para el PDF. Si se pasa la huella esperada y no coincide con la firma actual, devuelve null.
     */
    public function dataUriFor(int $doctorId, ?string $expectedHash = null): ?string
    {
        try {
            $doctor = Doctor::query()->find($doctorId);

            if (!$this->has($doctor)) {
                return null;
            }

            if ($expectedHash !== null && $expectedHash !== '' && !hash_equals((string) $doctor->signature_hash, $expectedHash)) {
                return null;
            }

            return 'data:image/png;base64,' . base64_encode((string) $this->disk()->get((string) $doctor->signature_path));
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Cuenta los píxeles «con tinta» (opacos y no casi blancos). */
    private function inkPixels($img, int $w, int $h): int
    {
        $n = 0;

        for ($y = 0; $y < $h; $y += 2) {
            for ($x = 0; $x < $w; $x += 2) {
                $c = imagecolorat($img, $x, $y);

                if ((($c >> 24) & 0x7F) < 64) {
                    $lum = 0.299 * (($c >> 16) & 255) + 0.587 * (($c >> 8) & 255) + 0.114 * ($c & 255);

                    if ($lum < 200) {
                        $n++;
                    }
                }
            }
        }

        return $n;
    }
}
