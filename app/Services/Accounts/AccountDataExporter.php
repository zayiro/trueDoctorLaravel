<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Models\Certificate;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\DoctorPayout;
use App\Models\Patient;
use App\Models\PayoutReport;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * «Descargar mis datos»: arma, en el momento, una copia de la información del propio usuario.
 *  - Paciente: ZIP con datos-personales.pdf, historia-clinica.pdf, los certificados firmados y un LEEME.
 *  - Médico / clínica: un PDF con su perfil, resumen de citas (SIN datos de pacientes), certificados emitidos y pagos.
 * No guarda nada: devuelve un archivo temporal que el controlador entrega y borra.
 */
class AccountDataExporter
{
    private const LIMIT = 1000;

    /** @return array{path: string, name: string, mime: string} */
    public function build(User $user): array
    {
        if (! in_array($user->role, ['patient', 'doctor', 'clinic'], true)) {
            throw new DomainException('Esta cuenta no tiene datos para descargar desde aquí.');
        }

        $stamp = now((string) config('app.timezone', 'America/Bogota'))->format('Ymd');
        $main = Pdf::loadHTML($this->html($user))->setPaper('letter')->output();

        if ($user->role !== 'patient') {
            $path = $this->temp();
            file_put_contents($path, $main);

            return ['path' => $path, 'name' => 'OpenDoctor_mis-datos_' . $stamp . '.pdf', 'mime' => 'application/pdf'];
        }

        return ['path' => $this->zip($user, $main), 'name' => 'OpenDoctor_mis-datos_' . $stamp . '.zip', 'mime' => 'application/zip'];
    }

    public function html(User $user): string
    {
        return view('account.data.export', $this->data($user))->render();
    }

    /** @return array{title: string, subtitle: string, sections: list<array<string, mixed>>} */
    public function data(User $user): array
    {
        $sections = match ($user->role) {
            'patient' => $this->patientSections($user),
            'doctor' => $this->doctorSections($user),
            'clinic' => $this->clinicSections($user),
            default => throw new DomainException('Esta cuenta no tiene datos para descargar desde aquí.'),
        };

        return [
            'title' => 'Mis datos en OpenDoctor',
            'subtitle' => $user->name . ' · generado el ' . $this->dt(now()),
            'sections' => $sections,
        ];
    }

    // ───────────────────────── Paciente ─────────────────────────

    private function patientSections(User $user): array
    {
        $patient = $user->patient;
        if (! $patient) {
            throw new DomainException('No encontramos tu perfil de paciente.');
        }

        $s = [];
        $s[] = $this->account($user, 'Paciente');

        $this->section($s, 'Datos personales', fn () => $this->kv([
            'Documento de identidad' => $patient->identification,
            'Teléfono' => $patient->phone,
            'Fecha de nacimiento' => $this->d($patient->birth_date),
            'Género' => ['male' => 'Masculino', 'female' => 'Femenino', 'other' => 'Otro'][(string) $patient->gender] ?? $patient->gender,
            'Grupo sanguíneo' => $patient->blood_type,
            'Peso (kg)' => $patient->weight,
            'Estatura (m)' => $patient->height,
            'Seguro / EPS' => $patient->insurance?->name,
            'Condiciones permanentes' => $patient->permanent_conditions,
            'Departamento' => $patient->department?->name,
            'Ciudad' => $patient->city?->name,
            'Zona de residencia' => $patient->residence_zone,
            'Ocupación' => $patient->occupation,
            'Estado civil' => $patient->civil_status,
            'Pertenencia étnica' => $patient->ethnicity,
            'Tipo de afiliación' => $patient->affiliation_type,
            'Régimen' => $patient->regime_type,
            'Nivel Sisbén' => $patient->sisben_level,
            'Contacto de emergencia' => $patient->emergency_contact_name,
            'Teléfono del contacto' => $patient->emergency_contact_phone,
            'Parentesco del contacto' => $patient->emergency_contact_relationship,
        ]));

        $this->section($s, 'Alergias', fn () => $this->tbl(['Alergia', 'Tipo', 'Gravedad', 'Reacción'],
            $patient->allergies()->get()->map(fn ($a) => [
                $a->name,
                ['drug' => 'Medicamento', 'food' => 'Alimento', 'environment' => 'Ambiente', 'other' => 'Otro'][(string) $a->type] ?? $a->type,
                ['mild' => 'Leve', 'moderate' => 'Moderada', 'severe' => 'Grave'][(string) $a->severity] ?? $a->severity,
                $a->reaction,
            ])->all(), 'No tienes alergias registradas.'));

        $this->section($s, 'Medicamentos', fn () => $this->tbl(['Medicamento', 'Dosis', 'Frecuencia', 'Notas', 'En uso'],
            $patient->medications()->get()->map(fn ($m) => [$m->name, $m->dosage, $m->frequency, $m->notes, $m->active ? 'Sí' : 'No'])->all(),
            'No tienes medicamentos registrados.'));

        $this->section($s, 'Cirugías', fn () => $this->tbl(['Cirugía', 'Año', 'Observaciones', 'Complicaciones de anestesia'],
            $patient->surgeries()->get()->map(fn ($x) => [
                $x->name, $x->year, $x->observations,
                $x->anesthesia_complications ? 'Sí. ' . (string) $x->anesthesia_details : 'No',
            ])->all(), 'No tienes cirugías registradas.'));

        $this->section($s, 'Antecedentes familiares', fn () => $this->tbl(['Condición', 'Parentesco', 'Notas'],
            $patient->familyHistories()->get()->map(fn ($f) => [$f->condition, $f->relationship, $f->notes])->all(),
            'No tienes antecedentes familiares registrados.'));

        // consentimientos-base
        $fmtC = fn ($d) => $d ? \Carbon\Carbon::parse($d)->timezone('America/Bogota')->format('d/m/Y H:i') : '';
        $this->section($s, 'Consentimientos y autorizaciones', fn () => $this->tbl(['Autorización', 'Fecha', 'Cómo se dio', 'Estado'],
            $patient->consents()->orderBy('signed_at')->get()->map(fn ($c) => [
                \App\Services\Consents\ConsentService::label($c->type),
                $fmtC($c->signed_at),
                \App\Services\Consents\ConsentService::grantedLabel($c->granted_by),
                $c->revoked_at ? 'Retirada el ' . $fmtC($c->revoked_at) : 'Vigente',
            ])->all(),
            'Sin consentimientos registrados.'));

        $this->section($s, 'Aceptación de Términos y Política de Privacidad', fn () => $this->tbl(['Fecha', 'Versión', 'Dónde'],
            \Illuminate\Support\Facades\Schema::hasTable('terms_acceptances')
                ? \Illuminate\Support\Facades\DB::table('terms_acceptances')->where('user_id', $patient->user_id)->orderBy('accepted_at')->get()->map(fn ($r) => [
                    $fmtC($r->accepted_at), $r->version, $r->source === 'aviso' ? 'Aviso en el panel' : ($r->source === 'registro' ? 'Al crear la cuenta' : ''),
                ])->all()
                : [],
            'Sin aceptaciones registradas.'));

        $this->section($s, 'Citas', fn () => $this->tbl(['Referencia', 'Fecha', 'Hora', 'Profesional', 'Servicio', 'Modalidad', 'Estado', 'Pago', 'Valor'],
            $patient->appointments()->with(['doctor.user', 'service'])->orderByDesc('date')->limit(self::LIMIT)->get()->map(fn ($a) => [
                $a->reference,
                $this->d($a->date),
                substr((string) $a->start_time, 0, 5),
                $a->doctor?->user?->name,
                $a->service?->name,
                ($a->service?->type) === 'virtual' ? 'Virtual' : 'Presencial',
                $this->status($a->status),
                $this->payment($a->payment_status),
                $this->money(((float) $a->price) - ((float) $a->discount_amount)),
            ])->all(), 'No tienes citas.'));

        $this->section($s, 'Certificados', fn () => $this->tbl(['Código', 'Tipo', 'Estado', 'Consulta', 'Emitido'],
            Certificate::query()->where('patient_id', $patient->id)->orderByDesc('id')->limit(self::LIMIT)->get()->map(fn ($c) => [
                $c->code, $this->certType($c), $this->certStatus($c), $this->dt($c->consultation_at), $this->dt($c->issued_at),
            ])->all(), 'No tienes certificados.'));

        $this->section($s, 'Archivos adjuntos', fn () => $this->tbl(['Archivo', 'Origen', 'Subido el'],
            array_merge(
                $patient->attachments()->get()->map(fn ($a) => [$a->name, 'Historia clínica', $this->dt($a->created_at)])->all(),
                \App\Models\AppointmentFile::query()->whereIn('appointment_id', $patient->appointments()->pluck('id'))->get()
                    ->map(fn ($f) => [$f->original_name, 'Consulta (cita)', $this->dt($f->created_at)])->all()
            ), 'No tienes archivos adjuntos.'));

        $s[] = ['type' => 'note', 'title' => 'Historia clínica', 'text' => 'Tu historia clínica (evoluciones firmadas por tus médicos) va en el archivo historia-clinica.pdf del ZIP, y tus archivos adjuntos en la carpeta adjuntos/.'];

        return $s;
    }

    // ───────────────────────── Médico ─────────────────────────

    private function doctorSections(User $user): array
    {
        $doctor = $user->doctor;
        if (! $doctor) {
            throw new DomainException('No encontramos tu perfil de médico.');
        }
        $id = (int) $doctor->id;

        $s = [];
        $s[] = $this->account($user, 'Médico');

        $this->section($s, 'Perfil profesional', fn () => $this->kv([
            'Documento de identidad' => $doctor->identification,
            'Tarjeta profesional' => $doctor->medical_license,
            'Teléfono' => $doctor->phone,
            'País' => $doctor->country_name,
            'Años de experiencia' => $doctor->experience_years,
            'Idiomas' => is_array($doctor->languages) ? implode(', ', $doctor->languages) : $doctor->languages,
            'Especialidades' => $doctor->specialties()->get()->map(fn ($x) => $x->name ?? $x->title ?? null)->filter()->implode(', '),
            'Presentación' => $doctor->bio,
            'Estado de validación' => $doctor->validation_status,
            'Cuenta activa' => $doctor->active ? 'Sí' : 'No',
            'Firma electrónica cargada' => filled($doctor->signature_path) ? 'Sí' : 'No',
        ]));

        $this->section($s, 'Formación', fn () => $this->tbl(['Tipo', 'Título', 'Institución', 'Año'],
            $doctor->educations()->get()->map(fn ($e) => [$e->type, $e->title, $e->institution, $e->year])->all(), 'Sin formación registrada.'));

        $this->section($s, 'Seguros y EPS', fn () => $this->kv(['Con los que trabajas' => $doctor->insurances()->get()->pluck('name')->filter()->implode(', ')]));

        $this->section($s, 'Sedes', fn () => $this->addresses($doctor->addresses()->get()));

        $this->section($s, 'Publicaciones', fn () => $this->tbl(['Título', 'Estado', 'Publicada', 'Última edición'],
            $doctor->publications()->orderByDesc('id')->limit(self::LIMIT)->get()->map(fn ($p) => [
                $p->title,
                $p->statusLabel(),
                $p->published_at?->format('d/m/Y') ?? '—',
                ($p->content_updated_at ?? $p->updated_at)?->format('d/m/Y'),
            ])->all(), 'Sin publicaciones.'));

        $this->section($s, 'Clínicas vinculadas', fn () => $this->tbl(['Clínica', 'Estado', 'Relación'],
            $doctor->clinics()->with('user')->get()->map(fn ($c) => [$c->user?->name, $c->pivot?->status, $c->pivot?->relationship])->all(), 'No estás vinculado a clínicas.'));

        $this->section($s, 'Resumen de citas (sin datos de pacientes)', function () use ($id) {
            $q = DB::table('appointments')->whereNull('deleted_at')->where('doctor_id', $id);

            return $this->appointmentSummary($q);
        });

        $this->section($s, 'Detalle de citas (sin datos de pacientes)', fn () => $this->tbl(['Referencia', 'Fecha', 'Servicio', 'Modalidad', 'Estado', 'Pago', 'Tu parte'],
            \App\Models\Appointment::query()->where('doctor_id', $id)->with('service')->orderByDesc('date')->limit(self::LIMIT)->get()->map(fn ($a) => [
                $a->reference, $this->d($a->date), $a->service?->name, ($a->service?->type) === 'virtual' ? 'Virtual' : 'Presencial',
                $this->status($a->status), $this->payment($a->payment_status), $this->money((float) $a->doctor_amount),
            ])->all(), 'Sin citas.'));

        $this->section($s, 'Certificados emitidos (sin datos de pacientes)', fn () => $this->tbl(['Código', 'Tipo', 'Estado', 'Emitido'],
            Certificate::query()->where('doctor_id', $id)->orderByDesc('id')->limit(self::LIMIT)->get()->map(fn ($c) => [
                $c->code, $this->certType($c), $this->certStatus($c), $this->dt($c->issued_at),
            ])->all(), 'No has emitido certificados.'));

        $this->payouts($s, Doctor::class, $id);

        return $s;
    }

    // ───────────────────────── Clínica ─────────────────────────

    private function clinicSections(User $user): array
    {
        $clinic = $user->clinic;
        if (! $clinic) {
            throw new DomainException('No encontramos el perfil de tu clínica.');
        }
        $id = (int) $clinic->id;

        $s = [];
        $s[] = $this->account($user, 'Clínica');

        $this->section($s, 'Perfil institucional', fn () => $this->kv([
            'NIT' => $clinic->nit,
            'Código REPS' => $clinic->reps_code,
            'Teléfono' => $clinic->phone,
            'País' => $clinic->country_name,
            'Años de experiencia' => $clinic->experience_years,
            'Idiomas' => is_array($clinic->languages) ? implode(', ', $clinic->languages) : $clinic->languages,
            'Presentación' => $clinic->bio,
            'Estado de validación' => $clinic->validation_status,
            'Cuenta activa' => $clinic->active ? 'Sí' : 'No',
        ]));

        $this->section($s, 'Seguros y EPS', fn () => $this->kv(['Con los que trabajas' => $clinic->insurances()->get()->pluck('name')->filter()->implode(', ')]));

        $this->section($s, 'Sedes', fn () => $this->addresses($clinic->addresses()->get()));

        $this->section($s, 'Equipo médico', fn () => $this->tbl(['Médico', 'Tarjeta profesional', 'Estado', 'Relación'],
            $clinic->doctors()->with('user')->get()->map(fn ($d) => [$d->user?->name, $d->medical_license, $d->pivot?->status, $d->pivot?->relationship])->all(), 'Sin médicos vinculados.'));

        $this->section($s, 'Resumen de citas (sin datos de pacientes)', function () use ($id) {
            $addr = DB::table('addresses')->where('clinic_id', $id)->pluck('id')->all();
            $q = DB::table('appointments')->whereNull('deleted_at')->where(function ($w) use ($id, $addr) {
                $w->where('clinic_id', $id);
                if ($addr) {
                    $w->orWhereIn('address_id', $addr);
                }
            });

            return $this->appointmentSummary($q);
        });

        $this->payouts($s, Clinic::class, $id);

        return $s;
    }

    // ───────────────────────── Secciones comunes ─────────────────────────

    private function account(User $user, string $role): array
    {
        return $this->kv([
            'Nombre' => $user->name,
            'Correo' => $user->email,
            'Tipo de cuenta' => $role,
            'Cuenta creada' => $this->dt($user->created_at),
        ], 'Cuenta');
    }

    private function addresses($rows): array
    {
        return $this->tbl(['Sede', 'Dirección', 'Tipo', 'Teléfono', 'Activa'],
            $rows->map(fn ($a) => [$a->name, $a->address, $a->type === 'virtual' ? 'Virtual' : 'Presencial', $a->phone, $a->status ? 'Sí' : 'No'])->all(), 'Sin sedes.');
    }

    private function appointmentSummary($q): array
    {
        $byStatus = (clone $q)->selectRaw('status, count(*) as n')->groupBy('status')->get();
        $rows = ['Total de citas' => (string) $byStatus->sum('n')];
        foreach ($byStatus as $r) {
            $rows[$this->status($r->status)] = (string) $r->n;
        }
        $rows['Ingresos de citas pagadas'] = $this->money((float) ((clone $q)->where('payment_status', 'paid')->selectRaw('sum(price - discount_amount) as t')->value('t') ?? 0));

        return $this->kv($rows);
    }

    private function payouts(array &$s, string $class, int $id): void
    {
        $this->section($s, 'Pagos de OpenDoctor', fn () => $this->tbl(['Cita', 'Valor a pagar', 'Estado', 'Pagado el', 'Referencia'],
            DoctorPayout::query()->where('payable_type', $class)->where('payable_id', $id)->with('appointment')->orderByDesc('id')->limit(self::LIMIT)->get()->map(fn ($p) => [
                $p->appointment?->reference, $this->money((float) $p->amount_to_pay), $this->val($p->status) === 'paid' ? 'Pagado' : 'Pendiente', $this->dt($p->paid_at), $p->transfer_reference,
            ])->all(), 'Sin pagos.'));

        $this->section($s, 'Soportes de liquidación', fn () => $this->tbl(['Número', 'Total', 'Pagado el', 'Referencia'],
            PayoutReport::query()->where('payable_type', $class)->where('payable_id', $id)->orderByDesc('id')->limit(self::LIMIT)->get()->map(fn ($r) => [
                $r->number, $this->money((float) $r->total_amount), $this->dt($r->paid_at ?? $r->generated_at), $r->transfer_reference,
            ])->all(), 'Sin soportes.'));
    }

    // ───────────────────────── ZIP del paciente ─────────────────────────

    private function zip(User $user, string $mainPdf): string
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new DomainException('El servidor no puede crear el archivo ZIP en este momento. Intenta más tarde.');
        }

        $patient = $user->patient;
        $path = $this->temp();
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($path);
            throw new \RuntimeException('No pude crear el ZIP temporal.');
        }

        $included = ['datos-personales.pdf — tu perfil, alergias, medicamentos, cirugías, antecedentes, citas y certificados'];
        $zip->addFromString('datos-personales.pdf', $mainPdf);

        $history = $this->historyPdf($user, $patient);
        if ($history !== null) {
            $zip->addFromString('historia-clinica.pdf', $history);
            $included[] = 'historia-clinica.pdf — tus evoluciones clínicas firmadas';
        }

        $n = 0;
        try {
            $disk = Storage::disk((string) config('certificates.disk', 'private'));
            foreach (Certificate::query()->where('patient_id', $patient->id)->with('signedDocument')->orderBy('id')->limit(200)->get() as $c) {
                $p = $c->signedDocument?->storage_path;
                if ($p && $disk->exists($p)) {
                    $zip->addFromString('certificados/' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $c->code) . '.pdf', (string) $disk->get($p));
                    $n++;
                }
            }
        } catch (Throwable $e) {
            Log::warning('account.data.export.certificates_failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);
        }
        if ($n > 0) {
            $included[] = "certificados/ — $n certificado(s) firmado(s) originales";
        }

        $notes = [];
        try {
            $this->addAttachments($zip, $patient, $included, $notes);
        } catch (Throwable $e) {
            Log::warning('account.data.export.attachments_failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            $notes[] = 'No pudimos incluir tus archivos adjuntos en esta descarga.';
        }

        $zip->addFromString('LEEME.txt', $this->readme($user, $included, $notes));
        $zip->close();

        return $path;
    }

    /**
     * Archivos adjuntos del paciente: los de su historia (disco privado) y los de sus consultas (appointment_files).
     * Se agregan desde el disco sin cargarlos en memoria. Tope total ~150 MB; lo que no entre o no exista se avisa en el LEEME.
     */
    private function addAttachments(\ZipArchive $zip, Patient $patient, array &$included, array &$notes): void
    {
        $max = 150 * 1024 * 1024;
        $total = 0; $n = 0; $missing = 0; $big = 0; $used = [];

        $put = function (array $disks, ?string $path, string $folder, string $name) use ($zip, &$total, &$n, &$missing, &$big, &$used, $max) {
            $path = trim((string) $path);
            if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/')) {
                $missing++;

                return;
            }
            foreach ($disks as $d) {
                try {
                    $disk = Storage::disk($d);
                    if (! $disk->exists($path)) {
                        continue;
                    }
                    $abs = $disk->path($path);
                    if (! is_file($abs)) {
                        continue;
                    }
                    $size = (int) filesize($abs);
                    if ($total + $size > $max) {
                        $big++;

                        return;
                    }
                    $ext = pathinfo($path, PATHINFO_EXTENSION);
                    $safe = trim((string) preg_replace('/[^\p{L}\p{N}._ -]/u', '_', $name)) ?: 'archivo';
                    if ($ext !== '' && strtolower(pathinfo($safe, PATHINFO_EXTENSION)) !== strtolower($ext)) {
                        $safe .= '.' . $ext;
                    }
                    $entry = $folder . '/' . $safe;
                    for ($i = 2; isset($used[$entry]); $i++) {
                        $entry = $folder . '/' . pathinfo($safe, PATHINFO_FILENAME) . " ($i)" . ($ext !== '' ? '.' . $ext : '');
                    }
                    $used[$entry] = true;
                    $zip->addFile($abs, $entry);
                    $total += $size;
                    $n++;

                    return;
                } catch (Throwable $e) {
                    continue;
                }
            }
            $missing++;
        };

        foreach ($patient->attachments()->get() as $a) {
            $put(['private'], $a->file_path, 'adjuntos/historia', (string) $a->name);
        }

        $appts = $patient->appointments()->pluck('reference', 'id');
        if ($appts->isNotEmpty()) {
            foreach (\App\Models\AppointmentFile::query()->whereIn('appointment_id', $appts->keys()->all())->orderBy('id')->get() as $f) {
                $ref = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($appts[$f->appointment_id] ?? $f->appointment_id));
                $put(['public', 'private'], $f->path, 'adjuntos/consultas/' . $ref, (string) $f->original_name);
            }
        }

        if ($n > 0) {
            $included[] = "adjuntos/ — $n archivo(s) que subiste a tu historia o a tus consultas";
        }
        if ($missing > 0) {
            $notes[] = "$missing archivo(s) adjunto(s) figuran en tu cuenta pero ya no están en el servidor, por eso no se incluyen.";
        }
        if ($big > 0) {
            $notes[] = "$big archivo(s) adjunto(s) no entraron por el tamaño total de la descarga (máximo 150 MB). Pídenos una descarga aparte.";
        }
    }

    private function historyPdf(User $user, ?Patient $patient): ?string
    {
        if (! $patient) {
            return null;
        }

        try {
            $patient->load([
                'user', 'allergies', 'surgeries', 'familyHistories', 'medications',
                'histories' => fn ($q) => $q->whereIn('status', \App\Models\PatientHistory::CLOSED_STATUSES)->orderBy('created_at', 'desc'),
                'histories.doctor.user', 'histories.notes.doctor.user', 'attachments',
            ]);

            return Pdf::loadView('patient.pdf.clinical-history', [
                'patient' => $patient,
                'generatedBy' => $user->name . ' (Paciente)',
                'generationDate' => now((string) config('app.timezone', 'America/Bogota'))->format('d/m/Y H:i'),
            ])->setPaper('letter', 'portrait')->output();
        } catch (Throwable $e) {
            Log::warning('account.data.export.history_failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return null;
        }
    }

    private function readme(User $user, array $included, array $notes = []): string
    {
        return "Tus datos en OpenDoctor\n"
            . "Generado el " . $this->dt(now()) . " para " . $user->name . "\n\n"
            . "Qué incluye este ZIP:\n - " . implode("\n - ", $included) . "\n\n"
            . "Qué NO incluye:\n"
            . " - Datos de otras personas (por ejemplo notas privadas de tus médicos).\n"
            . ($notes ? ' - ' . implode("\n - ", $notes) . "\n" : '')
            . "\n"
            . "Este archivo se generó en el momento y no guardamos copia en nuestros servidores. Contiene información sensible: guárdalo en un lugar seguro.\n";
    }

    // ───────────────────────── Utilidades ─────────────────────────

    /** Una sección que falla no tumba la descarga: se avisa en el documento y se registra. */
    private function section(array &$sections, string $title, \Closure $make): void
    {
        try {
            $sections[] = ['title' => $title] + $make();
        } catch (Throwable $e) {
            Log::warning('account.data.export.section_failed', ['section' => $title, 'error' => $e->getMessage()]);
            $sections[] = ['type' => 'note', 'title' => $title, 'text' => 'No pudimos incluir esta sección en la descarga. Escríbenos si la necesitas.'];
        }
    }

    private function kv(array $rows, ?string $title = null): array
    {
        $out = ['type' => 'kv', 'rows' => array_map(fn ($v) => is_scalar($v) || $v === null ? $v : (string) $v, $rows)];

        return $title !== null ? ['title' => $title] + $out : $out;
    }

    private function tbl(array $columns, array $rows, string $empty = 'Sin registros.'): array
    {
        return ['type' => 'table', 'columns' => $columns, 'rows' => array_values($rows), 'empty' => $empty];
    }

    private function temp(): string
    {
        $p = tempnam(sys_get_temp_dir(), 'odx');
        if ($p === false) {
            throw new \RuntimeException('No pude crear un archivo temporal.');
        }

        return $p;
    }

    private function val($v): string
    {
        return $v instanceof \BackedEnum ? (string) $v->value : (string) $v;
    }

    private function d($v): ?string
    {
        return $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y') : null;
    }

    private function dt($v): ?string
    {
        return $v ? \Illuminate\Support\Carbon::parse($v)->setTimezone((string) config('app.timezone', 'America/Bogota'))->format('d/m/Y H:i') : null;
    }

    private function money(float $v): string
    {
        return '$' . number_format($v, 0, ',', '.');
    }

    private function status($v): string
    {
        $k = $this->val($v);

        return ['pending' => 'Pendiente', 'confirmed' => 'Confirmada', 'completed' => 'Completada', 'cancelled' => 'Cancelada', 'no_show' => 'No asistió', 'rescheduled' => 'Reprogramada'][$k]
            ?? ucfirst(str_replace('_', ' ', $k));
    }

    private function payment($v): string
    {
        $k = $this->val($v);

        return ['pending' => 'Pendiente', 'paid' => 'Pagado', 'failed' => 'Fallido', 'cancelled' => 'Cancelado', 'refunded' => 'Reembolsado'][$k]
            ?? ucfirst(str_replace('_', ' ', $k));
    }

    private function certType($c): string
    {
        try {
            return (string) $c->typeLabel();
        } catch (Throwable $e) {
            return (string) $c->type;
        }
    }

    private function certStatus($c): string
    {
        return $this->val($c->status) === 'revoked' ? 'Anulado' : 'Vigente';
    }
}
