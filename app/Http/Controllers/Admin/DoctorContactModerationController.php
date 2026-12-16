<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DoctorContactMessage;
use App\Services\DoctorContacts\DoctorContactModerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Mensajes que los visitantes escriben a un médico desde su perfil público: el administrador los aprueba (se reenvían al médico) o los descarta (se eliminan). */
class DoctorContactModerationController extends Controller
{
    public function index(Request $request)
    {
        $this->onlyAdmin($request);

        $status = $request->query('status') === 'approved' ? DoctorContactMessage::APPROVED : DoctorContactMessage::PENDING;

        return view('administrator.doctor-messages.index', [
            'items'         => DoctorContactMessage::with('doctor.user')->where('status', $status)->latest('id')->paginate(15)->withQueryString(),
            'status'        => $status,
            'pendingCount'  => DoctorContactMessage::where('status', DoctorContactMessage::PENDING)->count(),
            'approvedCount' => DoctorContactMessage::where('status', DoctorContactMessage::APPROVED)->count(),
        ]);
    }

    public function approve(Request $request, int $message, DoctorContactModerator $moderator): RedirectResponse
    {
        $this->onlyAdmin($request);
        [$ok, $text] = $moderator->approve(DoctorContactMessage::findOrFail($message), $request->user());

        return back()->with($ok ? 'success' : 'error', $text);
    }

    public function discard(Request $request, int $message, DoctorContactModerator $moderator): RedirectResponse
    {
        $this->onlyAdmin($request);
        [$ok, $text] = $moderator->discard(DoctorContactMessage::findOrFail($message));

        return back()->with($ok ? 'success' : 'error', $text);
    }

    private function onlyAdmin(Request $request): void
    {
        abort_unless($request->user() && $request->user()->role === 'admin', 403);
    }
}
