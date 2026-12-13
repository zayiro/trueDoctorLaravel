<?php

namespace App\Services\Questions;

use App\Models\Question;
use App\Models\Specialty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Una sola fuente de lo que es PÚBLICO de «Preguntas y respuestas»: una pregunta se ve en la web solo si está aprobada,
 * tiene su página (slug) y al menos UNA respuesta publicada (no oculta) y la sección está encendida.
 * Nunca se expone el correo, la IP ni ningún dato de quien preguntó.
 */
class QuestionCatalog
{
    public function base(): Builder
    {
        return Question::query()
            ->where('status', Question::STATUS_APPROVED)
            ->whereNotNull('slug')
            ->whereHas('publishedAnswers');
    }

    public function listing(?string $specialtySlug = null): LengthAwarePaginator
    {
        $query = $this->base()->with('specialty:id,name,slug')->withCount('publishedAnswers')
            ->orderByDesc('first_answer_at')->orderByDesc('id');

        if ($specialtySlug) {
            $query->whereHas('specialty', fn ($s) => $s->where('slug', $specialtySlug));
        }

        return $query->paginate(max(1, QuestionSettings::int('questions_public_per_page')))->withQueryString();
    }

    /** Las más recientes (para la página de preguntar). */
    public function latest(): Collection
    {
        return $this->base()->with('specialty:id,name,slug')->withCount('publishedAnswers')
            ->orderByDesc('first_answer_at')->orderByDesc('id')
            ->limit(max(1, QuestionSettings::int('questions_public_side_max')))->get();
    }

    public function findPublic(string $slug): ?Question
    {
        if (! QuestionSettings::enabled() || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || strlen($slug) > 160) {
            return null;
        }

        return $this->base()->where('slug', $slug)->with('specialty:id,name,slug')->first();
    }

    /** Otras preguntas de la misma especialidad. */
    public function related(Question $question): Collection
    {
        return $this->base()->where('specialty_id', $question->specialty_id)->whereKeyNot($question->id)
            ->with('specialty:id,name,slug')->withCount('publishedAnswers')
            ->orderByDesc('first_answer_at')->limit(max(1, QuestionSettings::int('questions_public_side_max')))->get();
    }

    /** Especialidades que ya tienen preguntas respondidas (para los filtros). */
    public function specialties(): Collection
    {
        return Specialty::query()->where('status', 1)
            ->whereIn('id', $this->base()->select('specialty_id'))
            ->orderBy('name')->get(['id', 'name', 'slug']);
    }

    /** Para el sitemap: la lista pública (vacía si la sección está apagada). */
    public function sitemapPages(): Collection
    {
        if (! QuestionSettings::enabled()) {
            return collect();
        }

        return $this->base()->select(['id', 'slug', 'updated_at'])
            ->withMax('publishedAnswers as last_answer_at', 'updated_at')
            ->orderByDesc('first_answer_at')->limit(5000)->get();
    }

    /** Da su dirección a una pregunta (la primera vez que recibe una respuesta). El id al final la hace única. */
    public function ensureSlug(Question $question): string
    {
        if ($question->slug) {
            return (string) $question->slug;
        }

        $flat = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $question->body)));
        $base = Str::slug(Str::limit($flat, 80, ''));
        $slug = ($base !== '' ? $base : 'pregunta') . '-' . $question->id;

        $question->forceFill(['slug' => $slug])->save();

        return $slug;
    }

    /** Red de seguridad (la corre la tarea horaria): preguntas con respuesta publicada que quedaron sin dirección. */
    public function backfillSlugs(): int
    {
        $n = 0;

        Question::query()->where('status', Question::STATUS_APPROVED)->whereNull('slug')->whereHas('publishedAnswers')
            ->orderBy('id')->chunkById(100, function ($rows) use (&$n) {
                foreach ($rows as $q) {
                    $this->ensureSlug($q);
                    $n++;
                }
            });

        return $n;
    }
}
