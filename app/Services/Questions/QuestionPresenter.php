<?php

namespace App\Services\Questions;

use App\Models\Doctor;
use App\Models\Question;
use App\Models\QuestionAnswer;
use Illuminate\Support\Facades\Storage;

/**
 * Una sola fuente para MOSTRAR las respuestas (página de seguimiento, y luego las páginas públicas):
 *  - médico visible: nombre actual, foto, estrellas, enlace a su perfil y botón de reservar;
 *  - médico que se retiró (cuenta existe pero ya no es visible): el nombre de entonces, sin enlace ni botón;
 *  - médico que borró su cuenta: «Un especialista de OpenDoctor» (no se muestra su nombre).
 */
final class QuestionPresenter
{
    /** «Dra. Ana Pérez» / «Dr. Juan Gómez» / «Dr(a). …» */
    public static function displayName(Doctor $doctor): string
    {
        $title = match ((string) $doctor->gender) {
            'female' => 'Dra.',
            'male'   => 'Dr.',
            default  => 'Dr(a).',
        };

        return $title . ' ' . trim((string) ($doctor->user?->name ?? 'Especialista'));
    }

    /** @return list<array<string,mixed>> */
    public static function answers(Question $question): array
    {
        $answers = $question->publishedAnswers()->orderBy('published_at')->get();

        return self::present($answers);
    }

    /** @param iterable<QuestionAnswer> $answers @return list<array<string,mixed>> */
    public static function present(iterable $answers): array
    {
        $answers = collect($answers);
        $ids = $answers->pluck('doctor_id')->filter()->unique()->values();

        $visible = $ids->isEmpty() ? collect() : Doctor::publiclyVisible()
            ->whereIn('id', $ids)
            ->with(['user:id,name,profile_photo_path', 'specialties:id,name'])
            ->get()->keyBy('id');

        $alive = $ids->isEmpty() ? collect() : Doctor::whereIn('id', $ids)->whereHas('user')->pluck('id')->flip();

        return $answers->map(function (QuestionAnswer $a) use ($visible, $alive) {
            $row = [
                'id'           => $a->id,
                'body'         => (string) $a->body,
                'published_at' => $a->published_at,
                'edited_at'    => $a->edited_at,
                'name'         => QuestionAnswer::ANONYMOUS_NAME,
                'specialty'    => null,
                'photo'        => null,
                'rating'       => null,
                'reviews'      => 0,
                'profile_url'  => null,
                'book_url'     => null,
            ];

            if ($a->doctor_id && $d = $visible->get($a->doctor_id)) {
                $photo = $d->user?->profile_photo_path;

                return array_merge($row, [
                    'name'        => self::displayName($d),
                    'specialty'   => $d->specialties->pluck('name')->first() ?: $a->doctor_specialty,
                    'photo'       => $photo ? url(Storage::url($photo)) : null,
                    'rating'      => (int) $d->reviews_count > 0 ? round((float) $d->rating, 1) : null,
                    'reviews'     => (int) $d->reviews_count,
                    'profile_url' => route('partner.profile.show', ['slug' => $d->slug]),
                    'book_url'    => route('partner.public.profile', ['slug' => $d->slug]),
                ]);
            }

            if ($a->doctor_id && $alive->has($a->doctor_id)) {
                // Se retiró: se conserva su respuesta con el nombre de entonces, pero sin enlace ni botón de reservar.
                return array_merge($row, ['name' => $a->doctor_name ?: QuestionAnswer::ANONYMOUS_NAME, 'specialty' => $a->doctor_specialty]);
            }

            return array_merge($row, ['specialty' => $a->doctor_specialty]);
        })->values()->all();
    }
}
