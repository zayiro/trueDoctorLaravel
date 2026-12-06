<?php

// publicaciones-web: cola y decisiones del administrador sobre las publicaciones (aprobar, dejar como está, rechazar) y su aviso al médico.
namespace App\Services\Publications;

use App\Mail\PublicationReviewMail;
use App\Models\Publication;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class PublicationModerationService
{
    public const FILTERS = ['pending', 'approved', 'rejected', 'hidden', 'all'];

    public function queue(string $filter, string $search = '', int $perPage = 15): LengthAwarePaginator
    {
        $query = Publication::query()->with(['doctor.user', 'doctor.specialties', 'categories']);

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $query->where(fn ($w) => $w->where('title', 'like', $like)
                ->orWhereHas('doctor.user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like)));
        }

        match ($filter) {
            'approved' => $query->where('status', Publication::STATUS_APPROVED)->orderByDesc('published_at'),
            'rejected' => $query->where('status', Publication::STATUS_REJECTED)->orderByDesc('reviewed_at'),
            'hidden'   => $query->where('status', Publication::STATUS_HIDDEN)->orderByDesc('updated_at'),
            'all'      => $query->orderByDesc('updated_at'),
            default    => $query->awaitingReview()->orderBy('updated_at'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /** @return array{pending: int, approved: int, rejected: int, hidden: int} */
    public function counts(): array
    {
        return [
            'pending'  => Publication::awaitingReview()->count(),
            'approved' => Publication::where('status', Publication::STATUS_APPROVED)->count(),
            'rejected' => Publication::where('status', Publication::STATUS_REJECTED)->count(),
            'hidden'   => Publication::where('status', Publication::STATUS_HIDDEN)->count(),
        ];
    }

    /**
     * Aprueba una publicación nueva o rechazada (se publica y el médico recibe un correo), o deja como está una publicación
     * ya publicada que el médico editó (no se envía correo: nunca dejó de verse).
     *
     * @return array{ok: bool, message: string}
     */
    public function approve(Publication $publication, int $adminUserId): array
    {
        if ($publication->status === Publication::STATUS_HIDDEN) {
            return ['ok' => false, 'message' => 'El médico la ocultó: no se puede aprobar hasta que la muestre de nuevo.'];
        }
        if ($publication->status === Publication::STATUS_APPROVED && ! $publication->edited_needs_review) {
            return ['ok' => false, 'message' => 'Esta publicación ya está publicada y no tiene cambios por revisar.'];
        }

        $wasPublished = $publication->status === Publication::STATUS_APPROVED;
        $publication->approve($adminUserId);

        if ($wasPublished) {
            return ['ok' => true, 'message' => 'Cambios aprobados. La publicación sigue visible.'];
        }

        $sent = $this->notify($publication, 'approved');

        return ['ok' => true, 'message' => $sent
            ? 'Publicación aprobada. El médico recibió un correo.'
            : 'Publicación aprobada. No pudimos enviar el correo al médico.'];
    }

    /**
     * Rechaza una publicación nueva o publicada (si estaba publicada deja de verse). El médico recibe el motivo por correo.
     *
     * @return array{ok: bool, message: string}
     */
    public function reject(Publication $publication, int $adminUserId, string $reason): array
    {
        if (! in_array($publication->status, [Publication::STATUS_PENDING, Publication::STATUS_APPROVED], true)) {
            return ['ok' => false, 'message' => 'Esta publicación no se puede rechazar en su estado actual.'];
        }

        $publication->reject($adminUserId, $reason);
        $sent = $this->notify($publication, 'rejected');

        return ['ok' => true, 'message' => $sent
            ? 'Publicación rechazada. El médico recibió un correo con el motivo.'
            : 'Publicación rechazada. No pudimos enviar el correo al médico.'];
    }

    /** El correo nunca debe deshacer ni frenar la decisión. */
    private function notify(Publication $publication, string $kind): bool
    {
        try {
            $email = trim((string) ($publication->doctor?->user?->email ?? ''));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return false;
            }
            Mail::to($email)->send(new PublicationReviewMail($publication, $kind));

            return true;
        } catch (\Throwable $e) {
            Log::warning('publication.mail.failed', ['publication_id' => $publication->id, 'kind' => $kind, 'error' => substr($e->getMessage(), 0, 300)]);

            return false;
        }
    }
}
