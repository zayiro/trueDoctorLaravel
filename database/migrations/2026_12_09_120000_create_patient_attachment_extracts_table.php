<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lo que la IA leyó de un archivo adjunto del paciente (una sola vez por archivo). El contenido va cifrado.
 * Se borra solo cuando se borra el archivo (cascada) y cuando el paciente retira su consentimiento.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('patient_attachment_extracts')) {
            return;
        }
        Schema::create('patient_attachment_extracts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('attachment_id')->unique();
            $table->unsignedBigInteger('patient_id')->index();
            $table->string('status', 10)->default('pending'); // pending | done | failed
            $table->longText('content')->nullable();          // cifrado (array)
            $table->string('provider', 20)->nullable();
            $table->string('model', 60)->nullable();
            $table->string('error', 255)->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
        });

        // Borrar en cascada con el archivo es un extra: si el motor o el tipo de la tabla no lo permite, el servicio borra por su cuenta.
        try {
            Schema::table('patient_attachment_extracts', function (Blueprint $table) {
                $table->foreign('attachment_id')->references('id')->on('patient_history_attachments')->cascadeOnDelete();
            });
        } catch (\Throwable $e) {
            // sin llave foránea
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_attachment_extracts');
    }
};
