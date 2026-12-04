<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DoctorAiChat;
use App\Services\DoctorAi\DoctorAiAccess;
use App\Services\DoctorAi\DoctorAiResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** chatmed: endpoints JSON del asistente clínico del médico (estado y pregunta). Independiente del chat de salud del paciente. */
class DoctorAiAssistantController extends Controller
{
    private const HTTP = [
        'disabled' => 403, 'forbidden' => 403, 'status' => 403, 'window' => 403, 'before' => 403, 'after' => 403,
        'empty' => 422, 'limit' => 429, 'daily' => 429, 'ai' => 503,
    ];

    public function state(Request $request, Appointment $appointment): JsonResponse
    {
        $access = new DoctorAiAccess();
        $check = $access->check($request->user(), $appointment);

        if (! $check['ok']) {
            return response()->json(['ok' => false, 'code' => $check['reason'], 'message' => $check['message']], 403);
        }

        $chat = DoctorAiChat::where('appointment_id', $appointment->id)->first();
        $messages = $chat
            ? $chat->messages()->orderBy('id')->get()->map(fn ($m) => ['role' => $m->role, 'content' => (string) $m->content])->all()
            : [];
        $used = (int) ($chat->user_message_count ?? 0);

        return response()->json([
            'ok' => true,
            'messages' => $messages,
            'remaining' => max(0, $check['max'] - $used),
            'max' => $check['max'],
            'tier' => $check['tier'],
            'endsIn' => max(0, $check['window']['end']->getTimestamp() - time()),
        ]);
    }

    public function message(Request $request, Appointment $appointment): JsonResponse
    {
        $text = mb_substr((string) $request->input('message', ''), 0, 4000);
        $r = (new DoctorAiResponder())->send($appointment, $request->user(), $text);

        return response()->json($r, $r['ok'] ? 200 : (self::HTTP[$r['code']] ?? 400));
    }
}
