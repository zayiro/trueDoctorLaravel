<?php

namespace App\Services\Questions;

use App\Models\Doctor;
use App\Models\Question;
use App\Notifications\NewQuestionNotification;
use Illuminate\Support\Facades\Log;

/** Avisa (campana del panel) a los médicos visibles de la especialidad cuando una pregunta queda aprobada. Una sola vez por pregunta. */
final class QuestionDoctorNotifier
{
    public function notifyApproved(Question $question): int
    {
        if ($question->status !== Question::STATUS_APPROVED || $question->doctors_notified_at) {
            return 0;
        }

        $sent = 0;

        try {
            $doctors = Doctor::publiclyVisible()
                ->whereHas('specialties', fn ($q) => $q->where('specialties.id', $question->specialty_id))
                ->with('user')
                ->get();

            foreach ($doctors as $doctor) {
                if ($doctor->user) {
                    $doctor->user->notify(new NewQuestionNotification($question));
                    $sent++;
                }
            }

            $question->forceFill(['doctors_notified_at' => now()])->save();
        } catch (\Throwable $e) {
            Log::warning('questions.doctor_notify_failed', ['question_id' => $question->id, 'error_class' => get_class($e)]);
        }

        return $sent;
    }
}
