<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionAnswer;
use App\Services\Questions\QuestionIntake;
use App\Services\Questions\QuestionModeration;
use App\Services\Questions\QuestionSettings;
use App\Services\Questions\QuestionTriageRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Cola de revisión de preguntas. Las decisiones viven en QuestionModeration. */
class QuestionModerationController extends Controller
{
    public function __construct(private readonly QuestionModeration $moderation)
    {
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $filter = in_array($request->query('f'), QuestionModeration::FILTERS, true) ? $request->query('f') : 'review';

        return view('administrator.questions.queue', [
            'questions'   => $this->moderation->queue($filter),
            'filter'      => $filter,
            'counts'      => $this->moderation->counts(),
            'specialties' => QuestionIntake::specialtyOptions(),
            'labels'      => QuestionTriageRules::REASON_LABELS,
            'autoMode'    => QuestionSettings::autoMode(),
            'min'         => QuestionSettings::int('questions_min_chars'),
            'max'         => QuestionSettings::int('questions_max_chars'),
        ]);
    }

    public function approve(Request $request, Question $question): RedirectResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $data = $request->validate([
            'body'         => ['nullable', 'string', 'max:' . QuestionSettings::int('questions_max_chars')],
            'specialty_id' => ['nullable', 'integer'],
        ]);

        $edited = isset($data['body']) && trim($data['body']) !== '' && trim($data['body']) !== trim((string) $question->body);
        $result = $this->moderation->approve($question, (int) $request->user()->id, $edited ? $data['body'] : null, isset($data['specialty_id']) ? (int) $data['specialty_id'] : null);

        return $this->back($request, $result);
    }

    public function reject(Request $request, Question $question): RedirectResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => 'Escribe el motivo: le llega a quien preguntó.']);

        return $this->back($request, $this->moderation->reject($question, (int) $request->user()->id, $data['reason']));
    }

    public function reopen(Request $request, Question $question): RedirectResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);

        return $this->back($request, $this->moderation->reopen($question, (int) $request->user()->id));
    }

    public function reassign(Request $request, Question $question): RedirectResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $data = $request->validate(['specialty_id' => ['required', 'integer']], ['specialty_id.required' => 'Elige la nueva especialidad.']);

        return $this->back($request, $this->moderation->reassign($question, (int) $request->user()->id, (int) $data['specialty_id']));
    }

    public function hideAnswer(Request $request, QuestionAnswer $answer): RedirectResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);

        return $this->back($request, $this->moderation->hideAnswer($answer, (int) $request->user()->id));
    }

    public function unhideAnswer(Request $request, QuestionAnswer $answer): RedirectResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);

        return $this->back($request, $this->moderation->unhideAnswer($answer, (int) $request->user()->id));
    }

    private function back(Request $request, array $result): RedirectResponse
    {
        $f = in_array($request->input('f'), QuestionModeration::FILTERS, true) ? $request->input('f') : 'review';

        return redirect()->route('administrator.questions.queue', ['f' => $f])->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
