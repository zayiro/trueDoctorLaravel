<?php

// publicaciones-panel: panel del médico para sus publicaciones. Las reglas viven en PublicationService, PublicationRules y Publication.
namespace App\Http\Controllers;

use App\Http\Requests\PublicationRequest;
use App\Models\Doctor;
use App\Models\Publication;
use App\Models\PublicationCategory;
use App\Services\Publications\PublicationService;
use App\Support\PublicationLimits;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PartnerPublicationController extends Controller
{
    public function __construct(private readonly PublicationService $publications)
    {
    }

    public function index()
    {
        $doctor = $this->doctor();

        return view('partner.publications.index', [
            'publications' => $doctor->publications()->with(['categories', 'media'])->orderByDesc('id')->paginate(10),
            'limits'       => PublicationLimits::forView($doctor),
            'blocked'      => $this->publications->blockReason($doctor),
        ]);
    }

    public function create()
    {
        $doctor = $this->doctor();

        return view('partner.publications.create', $this->formData($doctor, null) + [
            'blocked' => $this->publications->blockReason($doctor),
        ]);
    }

    public function store(PublicationRequest $request)
    {
        $result = $this->publications->create($this->doctor(), $request->contentData(), $request->file('media') ?? []);

        if ($result['errors']) {
            return back()->withInput()->withErrors(['publication' => $result['errors']]);
        }

        return redirect()->route('partner.publications.index')
            ->with('success', 'Tu publicación quedó en revisión. Se publicará cuando el equipo de OpenDoctor la apruebe.');
    }

    public function edit(Publication $publication)
    {
        Gate::authorize('manage', $publication);
        $doctor = $this->doctor();

        return view('partner.publications.edit', $this->formData($doctor, $publication) + [
            'blocked' => $this->publications->blockReason($doctor, false),
        ]);
    }

    public function update(PublicationRequest $request, Publication $publication)
    {
        Gate::authorize('manage', $publication);

        $result = $this->publications->update($publication, $request->contentData(), $request->file('media') ?? []);

        if ($result['errors']) {
            return back()->withInput()->withErrors(['publication' => $result['errors']]);
        }

        return redirect()->route('partner.publications.index')->with('success', match (true) {
            $result['publication']->isEditedAwaitingReview() => 'Cambios guardados. Tu publicación sigue visible mientras revisamos lo que cambiaste.',
            $result['publication']->status === Publication::STATUS_PENDING => 'Cambios guardados. Tu publicación está en revisión.',
            default => 'Cambios guardados.',
        });
    }

    public function hide(Publication $publication)
    {
        Gate::authorize('manage', $publication);

        return $publication->hideByDoctor()
            ? back()->with('success', 'Tu publicación quedó oculta. Ya no se ve en tu perfil ni en el listado.')
            : back()->with('error', 'Solo se pueden ocultar las publicaciones que ya están publicadas.');
    }

    public function unhide(Publication $publication)
    {
        Gate::authorize('manage', $publication);

        return $publication->showByDoctor()
            ? back()->with('success', 'Tu publicación volvió a mostrarse.')
            : back()->with('error', 'Esta publicación no estaba oculta.');
    }

    public function destroy(Publication $publication)
    {
        Gate::authorize('manage', $publication);
        $this->publications->delete($publication);

        return redirect()->route('partner.publications.index')->with('success', 'Publicación eliminada.');
    }

    // ------------------------------------------------------------------ internos

    private function doctor(): Doctor
    {
        $doctor = Auth::user()?->doctor;
        abort_unless($doctor instanceof Doctor, 403);

        return $doctor;
    }

    /** Lo que necesita el formulario (crear o editar): categorías, etiquetas CIE-10, topes y lo que ya tiene la publicación. */
    private function formData(Doctor $doctor, ?Publication $publication): array
    {
        $cieIds = old('cie10_ids', $publication ? $publication->cie10()->pluck('id')->all() : []);

        return [
            'publication'        => $publication,
            'categories'         => PublicationCategory::active()->get(['id', 'name']),
            'selectedCategories' => array_map('intval', (array) old('category_ids', $publication ? $publication->categories()->pluck('publication_categories.id')->all() : [])),
            'cieChips'           => $this->publications->cie10Chips((array) $cieIds),
            'limits'             => PublicationLimits::forView($doctor),
        ];
    }
}
