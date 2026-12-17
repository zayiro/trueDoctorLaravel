<?php

namespace App\Services\DoctorAi;

use App\Models\Appointment;
use App\Models\DoctorAiChat;
use App\Models\DoctorAiMessage;
use App\Models\User;
use App\Services\AiPrompts\EditablePrompt;
use App\Services\Countries\CountryCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * chatmed: orquesta una pregunta del médico al asistente clínico.
 * Acceso → limpieza → tope diario → cupo por cita (reserva atómica) → IA (modelo, luego respaldo) → respuesta.
 * Si la IA falla del todo, devuelve el cupo (la pregunta no se cuenta) y responde con un mensaje amable.
 * No lee ni escribe historia clínica, Scribe ni la cita; no recibe identificadores del paciente.
 */
class DoctorAiResponder
{
    public function __construct(
        private ?DoctorAiAccess $access = null,
        private ?DoctorAiClient $client = null,
    ) {
        $this->access ??= new DoctorAiAccess();
        $this->client ??= new DoctorAiClient();
    }

    /** @return array{ok: bool, code: string, message: ?string, reply: ?string, remaining: ?int, off_topic: bool} */
    public function send(Appointment $appointment, ?User $user, string $text): array
    {
        $check = $this->access->check($user, $appointment);
        if (! $check['ok']) {
            return $this->fail($check['reason'], (string) $check['message']);
        }

        $clean = DoctorAiText::clean($text, max(100, DoctorAiSettings::int('doctor_ai_max_chars')));
        if ($clean === '') {
            return $this->fail('empty', 'Escribe tu pregunta clínica.');
        }

        $doctor = $user->doctor;
        $cap = DoctorAiSettings::int('doctor_ai_daily_cap');
        if ($cap > 0 && $this->access->dailyUsed($doctor) >= $cap) {
            return $this->fail('daily', 'Llegaste al máximo de preguntas de hoy. Mañana podrás usar el asistente de nuevo.');
        }

        $chat = DoctorAiChat::firstOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'doctor_id' => $doctor->id,
                'user_id' => $user->id,
                'tier' => $check['tier'],
                'user_message_count' => 0,
                'offtopic_count' => 0,
                'purge_at' => $check['window']['end']->modify('+' . max(0, DoctorAiSettings::int('doctor_ai_purge_minutes')) . ' minutes'),
            ]
        );

        return $this->converse($chat, $appointment, $doctor, $clean, (int) $check['max'], (string) $check['tier']);
    }

    private function converse(DoctorAiChat $chat, Appointment $appointment, $doctor, string $clean, int $max, string $tier): array
    {
        // Reserva atómica del cupo: dos clics seguidos no pueden pasarse del límite.
        $claimed = DoctorAiChat::query()
            ->whereKey($chat->id)
            ->where('user_message_count', '<', $max)
            ->increment('user_message_count', 1, ['tier' => $tier]);

        if (! $claimed) {
            return $this->fail('limit', 'Usaste todas las preguntas del asistente en esta cita.', 0);
        }

        $userMsg = DoctorAiMessage::create([
            'doctor_ai_chat_id' => $chat->id, 'role' => 'user', 'kind' => 'question',
            'content' => $clean, 'counted' => true, 'off_topic' => false,
        ]);

        $rows = $chat->messages()->orderBy('id')->get(['role', 'content'])
            ->map(fn ($m) => ['role' => $m->role, 'content' => (string) $m->content])->all();
        $history = DoctorAiText::history($rows, (int) config('doctor_ai.history_messages', 12));

        $system = DoctorAiText::system($this->context($appointment, $doctor), max(50, DoctorAiSettings::int('doctor_ai_max_reply_words')), [
            'what' => EditablePrompt::text('doctor_ai', 'doctor_ai_prompt_what'),
            'how' => EditablePrompt::text('doctor_ai', 'doctor_ai_prompt_how'),
            'extra' => EditablePrompt::text('doctor_ai', 'doctor_ai_prompt_extra'),
        ]);

        $result = null;
        $models = array_values(array_unique(array_filter([
            (string) DoctorAiSettings::value('doctor_ai_model'),
            (string) DoctorAiSettings::value('doctor_ai_model_fallback'),
        ])));

        foreach ($models as $model) {
            try {
                $result = $this->client->ask($model, $system, $history);
                break;
            } catch (\Throwable $e) {
                Log::warning('doctor-ai: fallo de modelo', ['model' => $model, 'error' => mb_substr($e->getMessage(), 0, 200)]);
            }
        }

        if (! $result) {
            // Devolver el cupo: la pregunta no se cuenta si la IA no pudo responder.
            DoctorAiChat::query()->whereKey($chat->id)->where('user_message_count', '>', 0)->decrement('user_message_count');
            $userMsg->delete();

            return $this->fail('ai', 'El asistente no pudo responder ahora. Intenta de nuevo en un momento; esta pregunta no se descontó.', max(0, $max - (int) $chat->fresh()->user_message_count));
        }

        $off = (bool) $result['off_topic'];
        $limit = max(1, DoctorAiSettings::int('doctor_ai_offtopic_limit'));
        $reply = $result['reply'];

        if ($off) {
            $userMsg->update(['off_topic' => true]);
            $chat->increment('offtopic_count');
            if ((int) $chat->fresh()->offtopic_count > $limit) {
                $reply = 'Este asistente solo responde preguntas de medicina clínica. Reformula tu pregunta en ese ámbito.';
            }
        }

        DoctorAiMessage::create([
            'doctor_ai_chat_id' => $chat->id, 'role' => 'assistant', 'kind' => 'answer', 'content' => $reply,
            'counted' => false, 'off_topic' => $off, 'model' => $result['model'],
            'tokens_in' => $result['tokens_in'], 'tokens_out' => $result['tokens_out'],
        ]);

        $chat->increment('tokens_in', (int) $result['tokens_in'], ['tokens_out' => DB::raw('tokens_out + ' . (int) $result['tokens_out']), 'model' => $result['model']]);

        $used = (int) $chat->fresh()->user_message_count;

        return ['ok' => true, 'code' => 'ok', 'message' => null, 'reply' => $reply, 'remaining' => max(0, $max - $used), 'off_topic' => $off];
    }

    /** Contexto regional y de especialidad. Nunca incluye datos que identifiquen al paciente. */
    private function context(Appointment $appointment, $doctor): array
    {
        $name = function (?string $iso): string {
            $c = CountryCatalog::find($iso ?: CountryCatalog::DEFAULT_ISO);

            return (string) ($c['name'] ?? 'Colombia');
        };

        $specialties = '';
        if (DoctorAiSettings::int('doctor_ai_send_specialty') === 1) {
            try {
                $specialties = $doctor->specialties->map(fn ($s) => $s->name ?? $s->title ?? $s->label ?? null)->filter()->take(4)->implode(', ');
            } catch (\Throwable) {
                $specialties = '';
            }
        }

        return [
            'patient_country' => $name($appointment->patient_country),
            'doctor_country' => $name($appointment->provider_country),
            'specialties' => $specialties,
        ];
    }

    private function fail(string $code, string $message, ?int $remaining = null): array
    {
        return ['ok' => false, 'code' => $code, 'message' => $message, 'reply' => null, 'remaining' => $remaining, 'off_topic' => false];
    }
}
