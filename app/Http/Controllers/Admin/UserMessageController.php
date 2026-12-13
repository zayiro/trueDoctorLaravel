<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminMessage;
use App\Models\User;
use App\Services\AdminMessages\AdminMessageSettings;
use App\Services\AdminMessages\AdminMessenger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** Avisos del administrador (correo + notificación): a una persona desde el directorio de usuarios, o a un grupo. */
class UserMessageController extends Controller
{
    /** Historial de avisos y ajustes de envío. */
    public function index(Request $request)
    {
        $this->onlyAdmin($request);

        return view('administrator.messages.index', [
            'messages' => AdminMessage::with(['admin:id,name', 'target:id,name'])->latest('id')->paginate(15),
            'settings' => ['per_minute' => AdminMessageSettings::perMinute(), 'subject_max' => AdminMessageSettings::subjectMax(), 'body_max' => AdminMessageSettings::bodyMax()],
        ]);
    }

    public function create(Request $request, AdminMessenger $messenger)
    {
        $this->onlyAdmin($request);

        $counts = [];
        foreach (array_keys(AdminMessenger::AUDIENCES) as $a) {
            $counts[$a] = $messenger->countFor($a);
        }

        return view('administrator.messages.create', [
            'counts'      => $counts,
            'subjectMax'  => AdminMessageSettings::subjectMax(),
            'bodyMax'     => AdminMessageSettings::bodyMax(),
            'perMinute'   => AdminMessageSettings::perMinute(),
        ]);
    }

    /** Aviso a un grupo. La persona confirma el número exacto de destinatarios; si cambió mientras tanto, no se envía. */
    public function storeBulk(Request $request, AdminMessenger $messenger)
    {
        $this->onlyAdmin($request);

        $data = $request->validate([
            'audience'      => ['required', 'in:' . implode(',', array_keys(AdminMessenger::AUDIENCES))],
            'subject'       => ['required', 'string', 'min:3', 'max:' . AdminMessageSettings::subjectMax()],
            'body'          => ['required', 'string', 'min:5', 'max:' . AdminMessageSettings::bodyMax()],
            'confirm_total' => ['required', 'integer'],
            'confirm'       => ['accepted'],
        ], [
            'subject.required' => 'Escribe el asunto.',
            'body.required'    => 'Escribe el mensaje.',
            'confirm.accepted' => 'Confirma que quieres enviar el aviso a todas esas personas.',
        ]);

        $now = $messenger->countFor($data['audience']);
        if ($now === 0) {
            return back()->withInput()->with('error', 'No hay destinatarios en ese grupo.');
        }
        if ((int) $data['confirm_total'] !== $now) {
            return back()->withInput()->with('error', "El número de destinatarios cambió (ahora son {$now}). Revisa y confirma de nuevo.");
        }

        $message = $messenger->sendBulk($request->user(), $data['audience'], trim($data['subject']), trim($data['body']));

        return redirect()->route('administrator.messages.index')
            ->with('success', "Aviso en camino a {$message->total} personas. Se envía poco a poco; el avance aparece en la lista.");
    }

    /** Aviso a una persona (el popup del directorio). Los errores vuelven como mensaje en el directorio. */
    public function storeUser(Request $request, User $user, AdminMessenger $messenger)
    {
        $this->onlyAdmin($request);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'No puedes enviarte un aviso a ti mismo.');
        }

        $v = Validator::make($request->all(), [
            'subject' => ['required', 'string', 'min:3', 'max:' . AdminMessageSettings::subjectMax()],
            'body'    => ['required', 'string', 'min:5', 'max:' . AdminMessageSettings::bodyMax()],
        ], [
            'subject.required' => 'Escribe el asunto del aviso.',
            'body.required'    => 'Escribe el mensaje del aviso.',
            'subject.min'      => 'El asunto es muy corto.',
            'body.min'         => 'El mensaje es muy corto.',
        ]);
        if ($v->fails()) {
            return back()->with('error', $v->errors()->first());
        }

        if (! filter_var((string) $user->email, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'Esta cuenta no tiene un correo válido.');
        }

        $messenger->sendToUser($request->user(), $user, trim($request->input('subject')), trim($request->input('body')));

        return back()->with('success', "Aviso enviado a {$user->name}: le llega por correo y como notificación en su cuenta.");
    }

    public function saveSettings(Request $request)
    {
        $this->onlyAdmin($request);

        $data = $request->validate([
            'per_minute'  => ['required', 'integer', 'min:1', 'max:600'],
            'subject_max' => ['required', 'integer', 'min:20', 'max:150'],
            'body_max'    => ['required', 'integer', 'min:100', 'max:5000'],
        ]);
        AdminMessageSettings::save($data);

        return back()->with('success', 'Ajustes de envío guardados.');
    }

    private function onlyAdmin(Request $request): void
    {
        abort_unless($request->user() && $request->user()->role === 'admin', 403);
    }
}
