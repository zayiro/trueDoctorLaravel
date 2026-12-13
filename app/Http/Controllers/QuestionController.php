<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Services\Questions\QuestionCatalog;
use App\Services\Questions\QuestionIntake;
use App\Services\Questions\QuestionPresenter;
use App\Services\Questions\QuestionSettings;
use App\Support\QuestionText;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Preguntas de pacientes a los médicos (parte pública). Fase 1: recibir la pregunta y verificar el correo.
 * Páginas públicas: nunca un error crudo, siempre un mensaje amable.
 */
class QuestionController extends Controller
{
    public function __construct(private readonly QuestionIntake $intake, private readonly QuestionCatalog $catalog)
    {
    }

    public function index()
    {
        if (! QuestionSettings::enabled()) {
            return $this->unavailable();
        }

        return view('questions.index', [
            'specialties' => QuestionIntake::specialtyOptions(),
            'min'         => QuestionSettings::int('questions_min_chars'),
            'max'         => QuestionSettings::int('questions_max_chars'),
            'hours'       => max(1, QuestionSettings::int('questions_unverified_hours')),
            'emergency'   => QuestionSettings::emergencyLines(),
            'recent'      => $this->catalog->latest(),
        ]);
    }

    /** Listado público de preguntas respondidas. Las páginas filtradas o de la 2 en adelante no se indexan. */
    public function answered(Request $request)
    {
        if (! QuestionSettings::enabled()) {
            return $this->unavailable();
        }

        $current   = Str::slug((string) $request->query('specialty', '')) ?: null;
        $questions = $this->catalog->listing($current);

        return view('questions.answered', [
            'questions'   => $questions,
            'specialties' => $this->catalog->specialties(),
            'current'     => $current,
            'noindex'     => $current !== null || $questions->currentPage() > 1,
            'emergency'   => QuestionSettings::emergencyLines(),
        ]);
    }

    /** Una pregunta respondida. Si no existe o ya no se puede mostrar: mensaje amable (404, sin apariencia de error). */
    public function show(string $slug)
    {
        $question = $this->catalog->findPublic($slug);
        $answers  = $question ? QuestionPresenter::answers($question) : [];

        if (! $question || $answers === []) {
            return response()->view('questions.message', [
                'title' => 'Esta pregunta no está disponible',
                'text'  => 'Puede que ya no se muestre o que todavía no tenga respuesta. Mira otras preguntas que han respondido nuestros médicos.',
                'cta'   => ['label' => 'Ver preguntas respondidas', 'url' => route('questions.answered')],
            ], 404)->header('X-Robots-Tag', 'noindex');
        }

        return view('questions.show', [
            'question'  => $question,
            'answers'   => $answers,
            'related'   => $this->catalog->related($question),
            'emergency' => QuestionSettings::emergencyLines(),
        ]);
    }

    public function store(Request $request)
    {
        if (! QuestionSettings::enabled()) {
            return $this->unavailable();
        }

        $request->merge(['body' => QuestionText::clean($request->input('body')), 'email' => trim((string) $request->input('email'))]);

        $min = QuestionSettings::int('questions_min_chars');
        $max = QuestionSettings::int('questions_max_chars');
        $ids = array_column(QuestionIntake::specialtyOptions(), 'id');

        $data = $request->validate([
            'body'         => ['required', 'string', "min:$min", "max:$max", fn ($attr, $value, $fail) => QuestionText::hasLetters($value) ? null : $fail('Escribe tu pregunta con tus propias palabras.')],
            'specialty_id' => ['required', 'integer', Rule::in($ids)],
            'email'        => ['required', 'email:rfc', 'max:190'],
            'accept_terms'  => ['accepted'],
            'accept_health' => ['accepted'],
            'accept_followup' => ['nullable', 'boolean'],
        ], [
            'body.required'          => 'Escribe tu pregunta.',
            'body.min'               => "Cuéntanos un poco más: la pregunta necesita al menos $min caracteres.",
            'body.max'               => "La pregunta es muy larga (máximo $max caracteres).",
            'specialty_id.required'  => 'Elige la especialidad a la que va tu pregunta.',
            'specialty_id.in'        => 'Elige una de las especialidades de la lista.',
            'email.required'         => 'Escribe tu correo: solo lo usamos para avisarte la respuesta.',
            'email.email'            => 'Revisa tu correo: no parece válido.',
            'accept_terms.accepted'  => 'Debes aceptar los términos y la política de privacidad.',
            'accept_health.accepted' => 'Necesitamos tu consentimiento para tratar los datos de salud de tu pregunta.',
        ]);

        $result = $this->intake->submit([
            'body'         => $data['body'],
            'specialty_id' => (int) $data['specialty_id'],
            'email'        => $data['email'],
            'followup'     => $request->boolean('accept_followup'),
        ], $request->ip());

        if (! $result['ok']) {
            $message = match ($result['reason']) {
                QuestionIntake::REASON_EMAIL_LIMIT, QuestionIntake::REASON_IP_LIMIT => 'Enviaste varias preguntas seguidas. Espera un rato e inténtalo de nuevo.',
                default => 'No pudimos enviarte el correo de confirmación. Inténtalo de nuevo en unos minutos.',
            };

            return back()->withInput($request->except('email'))->withErrors(['limit' => $message]);
        }

        return redirect()->route('questions.index')->with('sent', true);
    }

    public function status(string $token)
    {
        $question = Question::findByToken($token);

        if (! $question || $question->isExpired()) {
            return $this->invalid();
        }

        return view('questions.status', [
            'question'  => $question->loadMissing('specialty'),
            'token'     => $token,
            'hours'     => max(1, QuestionSettings::int('questions_unverified_hours')),
            'canResend' => $question->isUnverified() && $question->resend_count < QuestionSettings::int('questions_resend_max'),
            'answers'   => $question->status === Question::STATUS_APPROVED || $question->status === Question::STATUS_EXPIRED ? QuestionPresenter::answers($question) : [],
            'urgent'    => $question->urgency === 'Alta' && ! $question->isUnverified(),
            'emergency' => QuestionSettings::emergencyLines(),
        ]);
    }

    public function confirm(string $token)
    {
        $question = Question::findByToken($token);

        if (! $question || ! $this->intake->confirm($question)) {
            return $this->invalid();
        }

        return redirect()->route('questions.status', ['token' => $token])->with('confirmed', true);
    }

    public function resend(string $token)
    {
        $question = Question::findByToken($token);

        if (! $question || $question->isExpired()) {
            return $this->invalid();
        }

        $result = $this->intake->resend($question);

        if ($result['ok']) {
            return $this->message('Te enviamos un enlace nuevo', 'Revisa tu correo (y la carpeta de spam). El enlace anterior ya no sirve.');
        }

        $text = match ($result['reason']) {
            QuestionIntake::REASON_TOO_SOON    => 'Acabamos de enviarte el correo. Espera unos minutos antes de pedir otro.',
            QuestionIntake::REASON_MAX_RESENDS => 'Ya te lo reenviamos varias veces. Si no te llega, escribe de nuevo tu pregunta con otro correo.',
            default                            => 'No pudimos reenviar el correo ahora. Inténtalo de nuevo en unos minutos.',
        };

        return redirect()->route('questions.status', ['token' => $token])->withErrors(['resend' => $text]);
    }

    public function terms()
    {
        if (! QuestionSettings::enabled()) {
            return $this->unavailable();
        }

        return view('questions.terms', [
            'hours'   => max(1, QuestionSettings::int('questions_unverified_hours')),
            'days'    => QuestionSettings::followupDays(),
            'version' => config('questions.terms_version'),
        ]);
    }

    private function unavailable()
    {
        return response()->view('questions.message', [
            'title' => 'Muy pronto: preguntas a nuestros médicos',
            'text'  => 'Estamos preparando esta sección. Mientras tanto, puedes buscar un especialista y agendar tu cita.',
            'cta'   => ['label' => 'Buscar un especialista', 'url' => url('/search')],
        ])->header('X-Robots-Tag', 'noindex');
    }

    private function invalid()
    {
        return response()->view('questions.message', [
            'title' => 'Este enlace ya no es válido',
            'text'  => 'Pudo vencer o ya se usó. Si quieres, escribe tu pregunta de nuevo.',
            'cta'   => ['label' => 'Hacer una pregunta', 'url' => route('questions.index')],
        ])->header('X-Robots-Tag', 'noindex');
    }

    private function message(string $title, string $text)
    {
        return response()->view('questions.message', ['title' => $title, 'text' => $text, 'cta' => null])->header('X-Robots-Tag', 'noindex');
    }
}
