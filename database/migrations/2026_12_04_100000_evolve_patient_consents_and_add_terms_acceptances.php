<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base de consentimientos:
 *  - Evoluciona patient_consents (teleconsulta, grabación con IA, datos sensibles) sin tocar sus datos.
 *  - Crea terms_acceptances: historial de pruebas de aceptación de Términos/Política (solo se agrega).
 */
return new class extends Migration
{
    private array $addedCols = ['appointment_id', 'version', 'granted_by', 'revoked_at', 'user_agent'];

    public function up(): void
    {
        // 1) doctor_id y file_path dejan de ser obligatorios (un consentimiento digital no siempre tiene doctor ni archivo).
        $fk = collect(Schema::getForeignKeys('patient_consents'))
            ->first(fn ($f) => in_array('doctor_id', $f['columns'] ?? [], true));
        if ($fk) {
            Schema::table('patient_consents', function (Blueprint $table) use ($fk) {
                $table->dropForeign($fk['name']);
            });
        }
        Schema::table('patient_consents', function (Blueprint $table) {
            $table->unsignedBigInteger('doctor_id')->nullable()->change();
            $table->string('file_path')->nullable()->change();
        });
        $fkBack = collect(Schema::getForeignKeys('patient_consents'))
            ->first(fn ($f) => in_array('doctor_id', $f['columns'] ?? [], true));
        if (! $fkBack) {
            Schema::table('patient_consents', function (Blueprint $table) {
                $table->foreign('doctor_id')->references('id')->on('doctors');
            });
        }

        // 2) Columnas nuevas.
        Schema::table('patient_consents', function (Blueprint $table) {
            if (! Schema::hasColumn('patient_consents', 'appointment_id')) {
                $table->unsignedBigInteger('appointment_id')->nullable()->index();
            }
            if (! Schema::hasColumn('patient_consents', 'version')) {
                $table->string('version', 40)->nullable();
            }
            if (! Schema::hasColumn('patient_consents', 'granted_by')) {
                $table->string('granted_by', 30)->default('patient'); // patient | doctor_attested | system
            }
            if (! Schema::hasColumn('patient_consents', 'revoked_at')) {
                $table->dateTime('revoked_at')->nullable();
            }
            if (! Schema::hasColumn('patient_consents', 'user_agent')) {
                $table->string('user_agent', 255)->nullable();
            }
        });

        // 3) Historial de aceptaciones de Términos / Política.
        if (! Schema::hasTable('terms_acceptances')) {
            Schema::create('terms_acceptances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('version', 40);
                $table->dateTime('accepted_at');
                $table->string('source', 30)->nullable(); // registro | aviso | otro
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    /** Quita solo lo agregado. doctor_id y file_path quedan opcionales (volver a obligatorios fallaría con filas sin doctor). */
    public function down(): void
    {
        Schema::dropIfExists('terms_acceptances');
        Schema::table('patient_consents', function (Blueprint $table) {
            foreach ($this->addedCols as $c) {
                if (Schema::hasColumn('patient_consents', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
