<?php

declare(strict_types=1);

namespace App\Services\PatientReport;

use App\Jobs\ExtractPatientAttachment;
use App\Models\Patient;
use App\Models\PatientAiReport;
use App\Models\PatientAttachmentExtract;
use App\Models\PatientConsent;
use App\Services\Consents\ConsentService;
use Illuminate\Support\Facades\DB;

/**
 * ÚNICO lugar que decide qué archivos adjuntos del paciente alimentan su informe con IA:
 * cuáles marcó, si dio su consentimiento aparte, el tope, y qué quedó leído (una sola vez por archivo).
 */
class PatientAttachmentExtraction
{
    public const STATES = ['Normal', 'Elevado', 'Bajo', 'Crítico'];

    /** ¿Aceptó el informe con IA Y el consentimiento aparte para leer sus archivos? */
    public function consented(Patient|int $patient): bool
    {
        $svc = app(ConsentService::class);

        return $svc->has($patient, ConsentService::AI_REPORT) && $svc->has($patient, ConsentService::AI_REPORT_FILES);
    }

    /** Cuántos archivos tiene incluidos hoy. */
    public function includedCount(int $patientId): int
    {
        return (int) DB::table('patient_history_attachments')->where('patient_id', $patientId)->where('ai_report_included', 1)->count();
    }

    /** @return array<int,array{id:int,included:bool,status:?string}> estado por archivo (para la pantalla), indexado por id */
    public function states(int $patientId): array
    {
        $ex = PatientAttachmentExtract::where('patient_id', $patientId)->pluck('status', 'attachment_id');
        $out = [];
        foreach (DB::table('patient_history_attachments')->where('patient_id', $patientId)->get(['id', 'ai_report_included']) as $r) {
            $out[(int) $r->id] = ['id' => (int) $r->id, 'included' => (bool) $r->ai_report_included, 'status' => $ex[$r->id] ?? null];
        }

        return $out;
    }

    /**
     * Lo que necesita la pantalla del paciente: sus archivos de «Registros Clínicos», cuáles están incluidos y cómo va su lectura.
     *
     * @return array{files:list<array{id:int,name:string,date:string,included:bool,status:?string}>,included:int,max:int}
     */
    public function listFor(Patient $patient): array
    {
        $status = PatientAttachmentExtract::where('patient_id', $patient->id)->pluck('status', 'attachment_id');
        $files = [];
        foreach (DB::table('patient_history_attachments')->where('patient_id', $patient->id)->orderByDesc('id')->get(['id', 'name', 'created_at', 'ai_report_included']) as $r) {
            $files[] = [
                'id'       => (int) $r->id,
                'name'     => self::text((string) $r->name, 80) ?: 'Archivo',
                'date'     => $r->created_at ? substr((string) $r->created_at, 0, 10) : '',
                'included' => (bool) $r->ai_report_included,
                'status'   => $status[$r->id] ?? null,
            ];
        }

        return ['files' => $files, 'included' => count(array_filter($files, fn ($f) => $f['included'])), 'max' => PatientReportSettings::filesMax()];
    }

    /** Marca o desmarca un archivo. Devuelve 'ok' | 'no_consent' | 'limit' | 'forbidden'. */
    public function setIncluded(Patient $patient, int $attachmentId, bool $on): string
    {
        $row = DB::table('patient_history_attachments')->where('id', $attachmentId)->where('patient_id', $patient->id)->first();
        if (! $row) {
            return 'forbidden';
        }

        if (! $on) {
            $this->drop($patient, $attachmentId);

            return 'ok';
        }

        if (! $this->consented($patient)) {
            return 'no_consent';
        }
        if (! $row->ai_report_included && $this->includedCount((int) $patient->id) >= PatientReportSettings::filesMax()) {
            return 'limit';
        }

        DB::table('patient_history_attachments')->where('id', $attachmentId)->update(['ai_report_included' => 1]);

        $extract = PatientAttachmentExtract::where('attachment_id', $attachmentId)->first();
        if ($extract && $extract->status === 'done') {
            app(PatientReportEligibility::class)->request($patient, true); // ya está leído: solo se actualiza el informe
        } elseif (! $extract || $extract->status !== 'pending') {
            PatientAttachmentExtract::updateOrCreate(
                ['attachment_id' => $attachmentId],
                ['patient_id' => $patient->id, 'status' => 'pending', 'content' => null, 'error' => null, 'generated_at' => null],
            );
            ExtractPatientAttachment::dispatch($attachmentId);
        }

        return 'ok';
    }

    /** Desmarca el archivo: se borra lo que se leyó de él y se rehace el informe sin ese contenido. */
    private function drop(Patient $patient, int $attachmentId): void
    {
        DB::table('patient_history_attachments')->where('id', $attachmentId)->update(['ai_report_included' => 0]);
        $this->forget($patient, $attachmentId);
    }

    /** Borra lo leído de un archivo; si había aportado al informe, el informe se borra y se rehace. */
    private function forget(Patient|int $patient, int $attachmentId): void
    {
        $patientId = $patient instanceof Patient ? (int) $patient->id : $patient;
        $contributed = PatientAttachmentExtract::where('attachment_id', $attachmentId)->where('status', 'done')->exists();
        PatientAttachmentExtract::where('attachment_id', $attachmentId)->delete();

        if ($contributed) {
            $this->resetReports($patientId);
        }
    }

    /** Los informes guardados contienen lo derivado del archivo: se borran y, si corresponde, se vuelve a generar. */
    private function resetReports(int $patientId): void
    {
        PatientAiReport::where('patient_id', $patientId)->delete();
        if ($p = Patient::find($patientId)) {
            app(PatientReportEligibility::class)->request($p, true);
        }
    }

    /** Lo llama el controlador JUSTO antes de borrar el archivo del paciente. */
    public function beforeDelete(int $patientId, int $attachmentId): void
    {
        try {
            $this->forget($patientId, $attachmentId);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('patient_attachment_extract.forget_failed', ['attachment_id' => $attachmentId, 'error' => class_basename($e)]);
        }
    }

    /** Retiro del consentimiento: se borra todo lo leído y se desmarcan los archivos. Devuelve si había algo. */
    public function purge(int $patientId): bool
    {
        $had = PatientAttachmentExtract::where('patient_id', $patientId)->exists()
            || DB::table('patient_history_attachments')->where('patient_id', $patientId)->where('ai_report_included', 1)->exists();

        PatientAttachmentExtract::where('patient_id', $patientId)->delete();
        DB::table('patient_history_attachments')->where('patient_id', $patientId)->where('ai_report_included', 1)->update(['ai_report_included' => 0]);

        return $had;
    }

    /** Retiro del consentimiento de archivos: se purga y, si había contribuido, el informe se rehace. */
    public function purgeAndReset(int $patientId): void
    {
        if ($this->purge($patientId)) {
            $this->resetReports($patientId);
        }
    }

    /** @return list<array{archivo:string,fecha:string,hallazgos:list<array{parametro:string,valor:string,estado:string}>,conclusion:string}> */
    public function forReport(Patient $patient): array
    {
        if (! $this->consented($patient)) {
            return [];
        }

        $rows = DB::table('patient_attachment_extracts as e')
            ->join('patient_history_attachments as a', 'a.id', '=', 'e.attachment_id')
            ->where('e.patient_id', $patient->id)->where('e.status', 'done')->where('a.ai_report_included', 1)
            ->orderBy('a.id')->limit(PatientReportSettings::filesMax())
            ->get(['e.id as extract_id', 'a.name', 'a.created_at']);

        $out = [];
        foreach ($rows as $r) {
            $ex = PatientAttachmentExtract::find($r->extract_id);
            $c = $ex?->content;
            if (! is_array($c)) {
                continue;
            }
            $name = preg_replace('/\.[A-Za-z0-9]{2,5}$/', '', (string) $r->name);
            $out[] = [
                'archivo'    => self::text($name, 60) ?: 'Archivo adjunto',
                'fecha'      => $r->created_at ? substr((string) $r->created_at, 0, 10) : '',
                'hallazgos'  => $c['hallazgos'] ?? [],
                'conclusion' => (string) ($c['conclusion'] ?? ''),
            ];
        }

        return $out;
    }

    /** Texto de la IA o del nombre del archivo: sin etiquetas HTML y con el limpiado y tope del informe. */
    private static function text(?string $v, int $max): string
    {
        return PatientReportText::clean(strip_tags((string) $v), $max);
    }

    /**
     * Deja del resultado de la IA solo lo que el informe necesita, limpio y acotado.
     *
     * @return array{tipo:string,hallazgos:list<array{parametro:string,valor:string,estado:string}>,conclusion:string}
     */
    public static function normalize(array $result): array
    {
        $hallazgos = [];
        foreach (array_slice((array) ($result['hallazgos_clave'] ?? []), 0, 15) as $h) {
            if (! is_array($h)) {
                continue;
            }
            $param = self::text((string) ($h['parametro'] ?? ''), 80);
            if ($param === '') {
                continue;
            }
            $estado = (string) ($h['estado'] ?? '');
            $hallazgos[] = [
                'parametro' => $param,
                'valor'     => self::text((string) ($h['valor_detectado'] ?? ''), 60),
                'estado'    => in_array($estado, self::STATES, true) ? $estado : '',
            ];
        }

        return [
            'tipo'       => self::text((string) ($result['nombre_examen'] ?? ''), 80),
            'hallazgos'  => $hallazgos,
            'conclusion' => self::text((string) ($result['conclusion_paciente'] ?? ''), 400),
        ];
    }
}
