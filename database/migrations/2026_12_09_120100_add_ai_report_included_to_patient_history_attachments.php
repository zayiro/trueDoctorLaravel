<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** El paciente marca qué archivos de «Registros Clínicos» entran a su informe con IA. Apagado por defecto. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('patient_history_attachments', 'ai_report_included')) {
            return;
        }
        Schema::table('patient_history_attachments', function (Blueprint $table) {
            $table->boolean('ai_report_included')->default(false);
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('patient_history_attachments', 'ai_report_included')) {
            Schema::table('patient_history_attachments', function (Blueprint $table) {
                $table->dropColumn('ai_report_included');
            });
        }
    }
};
