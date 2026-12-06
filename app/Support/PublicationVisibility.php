<?php

// publicaciones-web: quién tiene publicaciones visibles al público. Única fuente de la regla «médico visible + verificación vigente».
namespace App\Support;

use App\Models\Doctor;
use App\Models\Publication;

final class PublicationVisibility
{
    /**
     * Ids de los médicos cuyas publicaciones aprobadas se pueden mostrar: cuenta aprobada y activa (Doctor::publiclyVisible)
     * y, donde aplica ReTHUS (Colombia), verificación vigente. Si la verificación vence, sus publicaciones dejan de verse
     * solas (no se borran) y vuelven al renovarla.
     *
     * @return int[]
     */
    public static function doctorIds(): array
    {
        return Doctor::query()
            ->publiclyVisible()
            ->whereIn('id', Publication::query()->where('status', Publication::STATUS_APPROVED)->select('doctor_id'))
            ->with('user')
            ->get()
            ->filter(fn (Doctor $d) => ! $d->usesRethus() || $d->hasValidRethus())
            ->map(fn (Doctor $d) => (int) $d->id)
            ->values()
            ->all();
    }
}
