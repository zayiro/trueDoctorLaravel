<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orientación IA para el médico tratante: una fila por cita.
 * `content` va CIFRADO (cast encrypted:array del modelo): es información de salud.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('appointment_ai_briefs')) {
            return;
        }

        Schema::create('appointment_ai_briefs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('appointment_id')->unique();
            $table->string('status', 20)->default('pending')->index(); // pending | done | skipped | failed
            $table->longText('content')->nullable();                   // JSON cifrado
            $table->string('model', 60)->nullable();
            $table->unsignedInteger('tokens_in')->nullable();
            $table->unsignedInteger('tokens_out')->nullable();
            $table->string('error', 255)->nullable();                  // solo el tipo de fallo, nunca texto del paciente
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_ai_briefs');
    }
};
