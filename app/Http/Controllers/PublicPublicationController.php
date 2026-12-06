<?php

// publicaciones-web: páginas públicas de las publicaciones de los médicos (listado, una publicación y página del autor).
namespace App\Http\Controllers;

use App\Services\Publications\PublicationCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicPublicationController extends Controller
{
    public function __construct(private readonly PublicationCatalog $catalog)
    {
    }

    public function index(Request $request)
    {
        $category = Str::slug((string) $request->query('category', '')) ?: null;
        $search   = trim(Str::limit((string) $request->query('q', ''), 80, ''));

        $publications = $this->catalog->listing($category, $search !== '' ? $search : null);

        return view('public.publications.index', [
            'publications' => $publications,
            'categories'   => $this->catalog->categories(),
            'category'     => $category,
            'q'            => $search,
            // Las páginas filtradas o de la 2 en adelante no se indexan: la lista completa está en el sitemap.
            'noindex'      => $category !== null || $search !== '' || $publications->currentPage() > 1,
        ]);
    }

    public function show(string $slug)
    {
        $publication = $this->catalog->findPublic($slug);
        if (! $publication) {
            return $this->unavailable('Esta publicación no está disponible',
                'Puede que su autor la haya ocultado o que todavía esté en revisión. Mira otras publicaciones de nuestros médicos.');
        }

        return view('public.publications.show', [
            'publication' => $publication,
            'more'        => $this->catalog->moreFrom($publication),
        ]);
    }

    public function author(string $doctorSlug)
    {
        $doctor = $this->catalog->author($doctorSlug);
        if (! $doctor) {
            return $this->unavailable('Este médico no tiene publicaciones disponibles',
                'Por ahora no hay publicaciones para mostrar. Mira lo que han escrito otros médicos.');
        }

        return view('public.publications.author', [
            'doctor'       => $doctor,
            'publications' => $this->catalog->byAuthor($doctor),
        ]);
    }

    /** Respuesta amable: mantiene el 404 (bueno para buscadores) pero con una página cálida, sin apariencia de error. */
    private function unavailable(string $title, string $message)
    {
        return response()->view('public.publications.unavailable', ['title' => $title, 'message' => $message], 404);
    }
}
