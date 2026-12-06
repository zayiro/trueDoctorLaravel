<?php

// publicaciones-web: cola del administrador para revisar publicaciones. Las decisiones viven en PublicationModerationService.
namespace App\Http\Controllers;

use App\Http\Requests\PublicationRejectionRequest;
use App\Models\Publication;
use App\Services\Publications\PublicationModerationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminPublicationController extends Controller
{
    public function __construct(private readonly PublicationModerationService $moderation)
    {
    }

    public function index(Request $request)
    {
        $filter = in_array($request->query('f'), PublicationModerationService::FILTERS, true) ? $request->query('f') : 'pending';
        $q      = trim((string) $request->query('q', ''));

        return view('administrator.publications.index', [
            'publications' => $this->moderation->queue($filter, $q),
            'filter'       => $filter,
            'q'            => $q,
            'counts'       => $this->moderation->counts(),
        ]);
    }

    public function show(Publication $publication)
    {
        $publication->load(['doctor.user', 'doctor.specialties', 'categories', 'media', 'reviewer']);

        return view('administrator.publications.show', [
            'publication' => $publication,
            'cie10'       => $publication->cie10(),
        ]);
    }

    public function approve(Publication $publication)
    {
        $result = $this->moderation->approve($publication, (int) Auth::id());

        return redirect()->route('administrator.publications.index')->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function reject(PublicationRejectionRequest $request, Publication $publication)
    {
        $result = $this->moderation->reject($publication, (int) Auth::id(), (string) $request->validated('reason'));

        return redirect()->route('administrator.publications.index')->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
