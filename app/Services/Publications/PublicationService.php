<?php

// publicaciones-panel: crear, editar, ocultar y borrar publicaciones del médico (reglas y archivos). El controlador solo llama.
namespace App\Services\Publications;

use App\Models\Doctor;
use App\Models\GalleryImage;
use App\Models\Publication;
use App\Services\Media\MediaUploadService;
use App\Support\PublicationLimits;
use App\Support\PublicationRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class PublicationService
{
    public function __construct(private readonly MediaUploadService $media)
    {
    }

    /**
     * ¿Hay algo que le impida al médico publicar o editar ahora? (cuenta y ReTHUS; si es una publicación nueva, también el tope del mes)
     *
     * @return array{reason: string, action_url: ?string, action_label: ?string}|null
     */
    public function blockReason(Doctor $doctor, bool $newPublication = true): ?array
    {
        $eligibility = PublicationRules::eligibility($doctor);
        if (! $eligibility['ok']) {
            return [
                'reason'       => (string) $eligibility['reason'],
                'action_url'   => $eligibility['action_url'],
                'action_label' => $eligibility['action_url'] ? 'Ir a mi verificación' : null,
            ];
        }

        $limit = $newPublication ? PublicationLimits::check($doctor, 1, 0) : [];
        if ($limit) {
            return ['reason' => $limit[0], 'action_url' => url('/plans/show'), 'action_label' => 'Ver planes'];
        }

        return null;
    }

    /**
     * Crea la publicación (queda en revisión). Todo o nada: si algo falla no queda ni la fila ni los archivos.
     *
     * @param  array{title: string, body: string, category_ids: int[], cie10_ids: int[], consent: bool}  $data
     * @return array{errors: string[], publication: ?Publication}
     */
    public function create(Doctor $doctor, array $data, array $files): array
    {
        $eligibility = PublicationRules::eligibility($doctor);
        if (! $eligibility['ok']) {
            return $this->fail([(string) $eligibility['reason']]);
        }

        $inspected = $this->media->inspect($files, PublicationLimits::planFor($doctor));
        if ($inspected['errors']) {
            return $this->fail($inspected['errors']);
        }

        $newPhotos = count($inspected['plan']) - $inspected['videos'];
        $errors = array_merge(
            PublicationLimits::check($doctor, 1, $inspected['videos']),
            PublicationRules::checkMedia($newPhotos, $inspected['videos'], PublicationLimits::planFor($doctor)),
            $this->consentErrors(count($inspected['plan']) > 0, ! empty($data['consent']))
        );
        if ($errors) {
            return $this->fail($errors);
        }

        $stored = [];
        try {
            $publication = DB::transaction(function () use ($doctor, $data, $inspected, &$stored) {
                $p = Publication::create([
                    'doctor_id' => $doctor->id,
                    'title'     => $data['title'],
                    'body'      => $data['body'],
                    'patient_consent_confirmed_at' => ($inspected['plan'] && ! empty($data['consent'])) ? now() : null,
                ]);
                $this->syncRelations($p, $data);
                $this->storeMedia($p, $doctor, $inspected['plan'], $stored);

                return $p;
            });
        } catch (\Throwable $e) {
            $this->deleteFiles($stored);
            report($e);

            return $this->fail(['No pudimos guardar la publicación. Intenta de nuevo en unos minutos.']);
        }

        return ['errors' => [], 'publication' => $publication];
    }

    /**
     * Guarda los cambios del médico. Las reglas de estado (aprobada → «Editada», rechazada → en revisión) viven en Publication.
     *
     * @return array{errors: string[], publication: ?Publication}
     */
    public function update(Publication $publication, array $data, array $files): array
    {
        if (! $publication->isEditableByDoctor()) {
            return $this->fail(['Esta publicación está oculta. Vuelve a mostrarla para poder editarla.']);
        }

        $doctor = $publication->doctor;
        $eligibility = PublicationRules::eligibility($doctor);
        if (! $eligibility['ok']) {
            return $this->fail([(string) $eligibility['reason']]);
        }

        $inspected = $this->media->inspect($files, PublicationLimits::planFor($doctor));
        if ($inspected['errors']) {
            return $this->fail($inspected['errors']);
        }

        $current   = $publication->media()->get();
        $removeIds = array_values(array_intersect(array_map('intval', $data['remove_media'] ?? []), $current->pluck('id')->map(fn ($i) => (int) $i)->all()));
        $kept      = $current->reject(fn ($m) => in_array((int) $m->id, $removeIds, true));
        $keptVideos = $kept->filter(fn ($m) => $m->isVideo())->count();
        $keptPhotos = $kept->count() - $keptVideos;
        $newPhotos  = count($inspected['plan']) - $inspected['videos'];
        $hasMedia   = ($kept->count() + count($inspected['plan'])) > 0;

        $errors = array_merge(
            PublicationLimits::check($doctor, 0, $inspected['videos']),
            PublicationRules::checkMedia($keptPhotos + $newPhotos, $keptVideos + $inspected['videos'], PublicationLimits::planFor($doctor)),
            $this->consentErrors($hasMedia, ! empty($data['consent']) || $publication->patient_consent_confirmed_at !== null)
        );
        if ($errors) {
            return $this->fail($errors);
        }

        $removedRows = $current->filter(fn ($m) => in_array((int) $m->id, $removeIds, true));
        $removedPaths = $removedRows->pluck('path')->all();
        $stored = [];

        try {
            DB::transaction(function () use ($publication, $doctor, $data, $inspected, $removedRows, $hasMedia, &$stored) {
                $publication->fill(['title' => $data['title'], 'body' => $data['body']]);
                if ($hasMedia && ! empty($data['consent']) && $publication->patient_consent_confirmed_at === null) {
                    $publication->patient_consent_confirmed_at = now();
                }
                $publication->saveAsDoctorEdit();
                $this->syncRelations($publication, $data);

                foreach ($removedRows as $row) {
                    $row->delete();
                }
                if ($inspected['plan']) {
                    $this->storeMedia($publication, $doctor, $inspected['plan'], $stored);
                }
                if ($inspected['plan'] || $removedRows->isNotEmpty()) {
                    $publication->flagMediaChanged(count($inspected['plan']) > 0);
                }
            });
        } catch (\Throwable $e) {
            $this->deleteFiles($stored);
            report($e);

            return $this->fail(['No pudimos guardar los cambios. Intenta de nuevo en unos minutos.']);
        }

        $this->deleteFiles($removedPaths);

        return ['errors' => [], 'publication' => $publication->refresh()];
    }

    /** Borra la publicación con sus fotos y videos (de la base y del disco). */
    public function delete(Publication $publication): void
    {
        $rows  = GalleryImage::query()->where('galleryable_type', Publication::class)->where('galleryable_id', $publication->id);
        $paths = (clone $rows)->pluck('path')->all();

        DB::transaction(function () use ($rows, $publication) {
            $rows->delete();
            $publication->delete();
        });

        $this->deleteFiles($paths);
    }

    /** Códigos CIE-10 para mostrarlos como etiquetas en el formulario: [{id, code, description}]. */
    public function cie10Chips(array $ids): array
    {
        $ids = collect($ids)->map(fn ($i) => (int) $i)->filter()->unique()->take(PublicationRules::CIE10_MAX)->values();
        if ($ids->isEmpty()) {
            return [];
        }

        return DB::table('cie10_codes')->whereIn('id', $ids)->orderBy('code')->get(['id', 'code', 'description'])
            ->map(fn ($r) => ['id' => (int) $r->id, 'code' => (string) $r->code, 'description' => (string) $r->description])
            ->all();
    }

    // ------------------------------------------------------------------ internos

    private function syncRelations(Publication $publication, array $data): void
    {
        $publication->categories()->sync(array_map('intval', $data['category_ids'] ?? []));
        $publication->syncCie10($data['cie10_ids'] ?? []);
    }

    /** Guarda los archivos en el disco y crea sus filas. $stored recibe las rutas guardadas para poder deshacer si algo falla. */
    private function storeMedia(Publication $publication, Doctor $doctor, array $plan, array &$stored): void
    {
        if (! $plan) {
            return;
        }

        $saved  = $this->media->store($plan, Publication::MEDIA_DIR . '/' . (int) $doctor->user_id);
        $stored = array_column($saved, 'path');

        $last = (int) (GalleryImage::query()
            ->where('galleryable_type', Publication::class)->where('galleryable_id', $publication->id)->max('order') ?? 0);

        $i = 0;
        foreach ($saved as $m) {
            GalleryImage::create([
                'galleryable_id'   => $publication->id,
                'galleryable_type' => Publication::class,
                'path'             => $m['path'],
                'type'             => $m['type'],
                'mime'             => $m['mime'],
                'size'             => $m['size'],
                'caption'          => null,
                'order'            => min(255, $last + (++$i)),
                'active'           => true,
            ]);
        }
    }

    private function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            try {
                Storage::disk('public')->delete($path);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /** @return string[] */
    private function consentErrors(bool $hasMedia, bool $consented): array
    {
        return ($hasMedia && ! $consented)
            ? ['Confirma que las fotos y videos no muestran pacientes identificables, o que tienes su autorización por escrito.']
            : [];
    }

    private function fail(array $errors): array
    {
        return ['errors' => array_values(array_unique($errors)), 'publication' => null];
    }
}
