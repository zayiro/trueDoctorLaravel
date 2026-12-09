<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de costos de los informes con IA. A propósito SIN paciente: solo medidas (modelo, tokens, dólares).
 * Así los costos sobreviven cuando se borran versiones viejas o un paciente retira su autorización.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('patient_ai_report_runs')) {
            return;
        }
        Schema::create('patient_ai_report_runs', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20);
            $table->string('model', 60);
            $table->unsignedInteger('tokens_in')->default(0);
            $table->unsignedInteger('tokens_out')->default(0);
            $table->decimal('cost_usd', 10, 6)->default(0);
            $table->timestamp('created_at')->nullable();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_ai_report_runs');
    }
};
