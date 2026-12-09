<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Informe clínico con IA del paciente: una fila por versión generada (el contenido va cifrado). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('patient_ai_reports')) {
            return;
        }
        Schema::create('patient_ai_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('patient_id');
            $table->string('status', 20)->default('pending'); // pending | done | failed
            $table->longText('content')->nullable();          // JSON cifrado (encrypted:array en el modelo)
            $table->string('provider', 20)->nullable();
            $table->string('model', 60)->nullable();
            $table->unsignedInteger('tokens_in')->nullable();
            $table->unsignedInteger('tokens_out')->nullable();
            $table->decimal('cost_usd', 10, 6)->nullable();
            $table->char('source_hash', 64)->nullable();      // huella de los datos clínicos con los que se generó
            $table->string('error', 255)->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
            $table->index(['patient_id', 'status', 'id']);
            $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_ai_reports');
    }
};
