<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Opciones del escriba:
 *  - patient_consents.scope: a qué se refiere la confirmación (consultation = se graba la consulta con el paciente;
 *    dictation = el profesional dicta su nota). NULL = confirmaciones anteriores, que eran de consulta.
 *  - patient_histories.ai_mode / ai_language: con qué modo e idioma se generó la nota asistida.
 *  - ai_scribe_settings.regional_spanish: usar «es-419» (español de Latinoamérica) para pacientes de LATAM. Apagado por defecto.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('patient_consents', 'scope')) {
            Schema::table('patient_consents', fn (Blueprint $t) => $t->string('scope', 20)->nullable()->after('type'));
        }
        if (! Schema::hasColumn('patient_histories', 'ai_mode')) {
            Schema::table('patient_histories', function (Blueprint $t) {
                $t->string('ai_mode', 20)->nullable()->after('ai_assisted');
                $t->string('ai_language', 10)->nullable()->after('ai_mode');
            });
        }
        if (! Schema::hasColumn('ai_scribe_settings', 'regional_spanish')) {
            Schema::table('ai_scribe_settings', fn (Blueprint $t) => $t->boolean('regional_spanish')->default(false)->after('default_language'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ai_scribe_settings', 'regional_spanish')) {
            Schema::table('ai_scribe_settings', fn (Blueprint $t) => $t->dropColumn('regional_spanish'));
        }
        if (Schema::hasColumn('patient_histories', 'ai_mode')) {
            Schema::table('patient_histories', fn (Blueprint $t) => $t->dropColumn(['ai_mode', 'ai_language']));
        }
        if (Schema::hasColumn('patient_consents', 'scope')) {
            Schema::table('patient_consents', fn (Blueprint $t) => $t->dropColumn('scope'));
        }
    }
};
