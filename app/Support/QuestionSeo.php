<?php

// Textos para buscadores y datos estructurados (QAPage) de las preguntas públicas. Una sola fuente.
namespace App\Support;

use App\Models\Question;
use Illuminate\Support\Str;

final class QuestionSeo
{
    private static function flat(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));
    }

    /** Título de la página: la primera frase de la pregunta (o sus primeras palabras). */
    public static function title(Question $q, int $limit = 110): string
    {
        $flat = self::flat((string) $q->body);

        if (preg_match('/^(.{15,}?[?!.])(\s|$)/us', $flat, $m)) {
            $flat = $m[1];
        }

        return Str::limit($flat, $limit - 1, '…'); // el «…» cuenta dentro del límite
    }

    public static function excerpt(string $text, int $limit = 160): string
    {
        return Str::limit(self::flat($text), $limit - 1, '…'); // el «…» cuenta dentro del límite
    }

    /** Descripción de la página: arranca con la respuesta del médico. */
    public static function description(Question $q, array $answers): string
    {
        $first = $answers[0] ?? null;

        return $first
            ? self::excerpt($first['name'] . ': ' . $first['body'], 160)
            : self::excerpt((string) $q->body, 160);
    }

    /** @param array<int,array<string,mixed>> $answers (de QuestionPresenter) */
    public static function jsonLd(Question $q, array $answers, string $url): string
    {
        $suggested = array_map(fn (array $a) => array_filter([
            '@type'       => 'Answer',
            'text'        => $a['body'],
            'dateCreated' => $a['published_at']?->toIso8601String(),
            'url'         => $url . '#respuesta-' . $a['id'],
            'author'      => array_filter(['@type' => 'Person', 'name' => $a['name'], 'url' => $a['profile_url'] ?? null, 'jobTitle' => $a['specialty'] ?? null]),
        ]), $answers);

        $data = [
            '@context'   => 'https://schema.org',
            '@type'      => 'QAPage',
            'url'        => $url,
            'inLanguage' => 'es',
            'mainEntity' => array_filter([
                '@type'           => 'Question',
                'name'            => self::title($q),
                'text'            => self::flat((string) $q->body),
                'answerCount'     => count($suggested),
                'datePublished'   => ($q->verified_at ?? $q->created_at)?->toIso8601String(),
                'inLanguage'      => 'es',
                'author'          => ['@type' => 'Person', 'name' => 'Paciente de OpenDoctor'],
                'suggestedAnswer' => $suggested,
            ]),
        ];

        return self::script($data);
    }

    /** @param iterable<Question> $questions */
    public static function listingJsonLd(iterable $questions): string
    {
        $items = [];
        $i = 1;
        foreach ($questions as $q) {
            $items[] = ['@type' => 'ListItem', 'position' => $i++, 'url' => route('questions.show', $q->slug), 'name' => self::title($q)];
        }

        return self::script([
            '@context'   => 'https://schema.org',
            '@type'      => 'CollectionPage',
            'name'       => 'Preguntas respondidas por médicos',
            'url'        => route('questions.answered'),
            'inLanguage' => 'es',
            'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $items],
        ]);
    }

    private static function script(array $data): string
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);

        return '<script type="application/ld+json">' . $json . '</script>';
    }
}
