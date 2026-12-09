<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Patients\PatientProfileSettings;
use App\Services\PatientReport\PatientAttachmentExtraction;
use App\Services\PatientReport\PatientReportConsent;
use App\Services\PatientReport\PatientReportEligibility;
use App\Services\PatientReport\PatientReportViewer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** «Mi informe con IA»: el paciente lo acepta, lo ve, decide si lo comparten sus médicos y puede retirarlo. Las reglas viven en los servicios. */
class PatientAiReportController extends Controller
{
    private const REFRESH_MESSAGES = [
        'unchanged'     => 'Tu informe ya está al día con tu información actual.',
        'refresh_limit' => 'Ya actualizaste tu informe hace poco. Inténtalo de nuevo más tarde.',
        'pending'       => 'Ya estamos preparando tu informe.',
    ];

    private const FILE_MESSAGES = [
        'no_consent' => 'Primero autoriza que la IA lea tus archivos.',
        'limit'      => 'Llegaste al máximo de archivos para tu informe. Quita uno para poder agregar otro.',
        'forbidden'  => 'No encontramos ese archivo.',
    ];

    public function show(PatientReportConsent $consent, PatientAttachmentExtraction $files)
    {
        if (! PatientProfileSettings::aiReportAnnounced()) {
            return redirect()->route('admin.dashboard');
        }

        $patient = $this->patient();
        $report = PatientReportViewer::forPatient($patient);
        $filesView = $report['accepted'] ? ['accepted' => $consent->filesAccepted($patient)] + $files->listFor($patient) : null;

        return view('patient.ai-report.show', ['report' => $report, 'files' => $filesView]);
    }

    public function acceptFiles(Request $request, PatientReportConsent $consent): RedirectResponse
    {
        $request->validate(['accept_files' => ['accepted']], ['accept_files.accepted' => 'Para que la IA lea tus archivos debes aceptar el aviso.']);

        return $consent->acceptFiles($this->patient()) === 'ok'
            ? back()->with('success', 'Listo. Ahora marca los archivos que quieres incluir en tu informe.')
            : back()->with('error', 'Primero genera tu informe con IA.');
    }

    public function withdrawFiles(PatientReportConsent $consent): RedirectResponse
    {
        $consent->withdrawFiles($this->patient());

        return back()->with('success', 'Retiraste el permiso: borramos lo que la IA había leído de tus archivos y rehacemos tu informe sin eso. Tus archivos siguen intactos en tus Registros Clínicos.');
    }

    public function toggleFile(Request $request, PatientAttachmentExtraction $files, int $attachment): RedirectResponse
    {
        $on = $request->boolean('include');
        $result = $files->setIncluded($this->patient(), $attachment, $on);

        if ($result !== 'ok') {
            return back()->with('error', self::FILE_MESSAGES[$result] ?? 'No pudimos actualizar ese archivo.');
        }

        return back()->with('success', $on
            ? 'Estamos leyendo el archivo; suele tardar uno o dos minutos y después se actualiza tu informe.'
            : 'Quitamos el archivo de tu informe y borramos lo que la IA había leído de él.');
    }

    public function accept(Request $request, PatientReportConsent $consent): RedirectResponse
    {
        $request->validate(['accept' => ['accepted']], ['accept.accepted' => 'Para generar tu informe debes aceptar el aviso.']);

        $result = $consent->accept($this->patient(), $request->boolean('share'));

        return $result === 'ok'
            ? back()->with('success', 'Listo, estamos preparando tu informe. Suele tardar uno o dos minutos.')
            : back()->with('error', 'Primero completa tu perfil de salud hasta la meta para habilitar tu informe.');
    }

    public function sharing(Request $request, PatientReportConsent $consent): RedirectResponse
    {
        $consent->setSharing($this->patient(), $request->boolean('share'));

        return back()->with('success', $request->boolean('share')
            ? 'Listo, tu informe se comparte con los médicos con los que tienes cita.'
            : 'Listo, dejamos de compartir tu informe con tus médicos. Queda la fecha en que lo retiraste.');
    }

    public function refresh(PatientReportEligibility $eligibility): RedirectResponse
    {
        $patient = $this->patient();

        if ($eligibility->request($patient, true)) {
            return back()->with('success', 'Estamos actualizando tu informe. Suele tardar uno o dos minutos.');
        }

        $reason = $eligibility->evaluate($patient, true)['reason'];

        return back()->with('error', self::REFRESH_MESSAGES[$reason] ?? 'Por ahora no podemos generar tu informe. Inténtalo de nuevo más tarde.');
    }

    public function withdraw(PatientReportConsent $consent): RedirectResponse
    {
        $consent->withdraw($this->patient());

        return redirect()->route('admin.dashboard')->with('success', 'Retiraste tu autorización: dejamos de generar tu informe, lo dejamos de compartir y borramos los informes y lo que la IA había leído de tus archivos.');
    }

    private function patient()
    {
        $patient = Auth::user()?->patient;
        abort_unless($patient, 404, 'No se encontró un perfil de paciente asociado a tu cuenta.');

        return $patient;
    }
}
