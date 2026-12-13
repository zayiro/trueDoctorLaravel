<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Question;
use App\Models\QuestionAnswer;
use App\Services\Questions\QuestionAnswering;
use App\Services\Questions\QuestionSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Panel del médico: preguntas de pacientes de sus especialidades. Las reglas viven en QuestionAnswering. */
class PartnerQuestionController extends Controller
{
    public function __construct(private readonly QuestionAnswering $answering)
    {
    }

    public function index(Request $request): View
    {
        $doctor = $this->doctor($request);
        $tab    = $request->query('tab') === 'mine' ? 'mine' : 'pending';

        return view('partner.questions.index', [
            'tab'       => $tab,
            'enabled'   => QuestionSettings::enabled(),
            'visible'   => Doctor::publiclyVisible()->whereKey($doctor->id)->exists(),
            'inbox'     => $tab === 'pending' ? $this->answering->inbox($doctor) : null,
            'mine'      => $tab === 'mine' ? $this->answering->mine($doctor) : null,
            'pending'   => QuestionAnswering::inboxCountFor($doctor),
        ]);
    }

    public function show(Request $request, Question $question): View
    {
        $doctor = $this->doctor($request);
        abort_unless($this->answering->canView($doctor, $question), 404);

        $mine = QuestionAnswer::where('question_id', $question->id)->where('doctor_id', $doctor->id)->first();

        return view('partner.questions.show', [
            'question' => $question->loadMissing('specialty:id,name'),
            'mine'     => $mine,
            'block'    => $mine ? null : $this->answering->blockReason($doctor, $question),
            'min'      => QuestionSettings::int('questions_answer_min_chars'),
            'max'      => QuestionSettings::int('questions_answer_max_chars'),
            'emergency' => QuestionSettings::emergencyLines(),
        ]);
    }

    public function answer(Request $request, Question $question): RedirectResponse
    {
        $doctor = $this->doctor($request);
        abort_unless($this->answering->canView($doctor, $question), 404);

        $data   = $request->validate(['body' => ['required', 'string', 'max:20000'], 'terms' => ['accepted']], ['body.required' => 'Escribe tu respuesta.', 'terms.accepted' => 'Confirma que entiendes el aviso para publicar.']);
        $result = $this->answering->publish($doctor, $question, $data['body']);

        return redirect()->route('partner.questions.show', $question)->with($result['ok'] ? 'success' : 'error', $result['message'])->withInput($result['ok'] ? [] : ['body' => $data['body']]);
    }

    public function update(Request $request, QuestionAnswer $answer): RedirectResponse
    {
        $doctor = $this->doctor($request);
        abort_unless((int) $answer->doctor_id === (int) $doctor->id, 404);

        $data   = $request->validate(['body' => ['required', 'string', 'max:20000']], ['body.required' => 'Escribe tu respuesta.']);
        $result = $this->answering->update($answer, $doctor, $data['body']);

        return redirect()->route('partner.questions.show', $answer->question_id)->with($result['ok'] ? 'success' : 'error', $result['message'])->withInput($result['ok'] ? [] : ['body' => $data['body']]);
    }

    public function destroy(Request $request, QuestionAnswer $answer): RedirectResponse
    {
        $doctor = $this->doctor($request);
        abort_unless((int) $answer->doctor_id === (int) $doctor->id, 404);

        $result = $this->answering->delete($answer, $doctor);

        return redirect()->route('partner.questions.index', ['tab' => 'mine'])->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    private function doctor(Request $request): Doctor
    {
        $doctor = $request->user()?->doctor;
        abort_unless($doctor, 403);

        return $doctor;
    }
}
