<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "No tengo ninguna": el paciente declara que una sección clínica (alergias, cirugías...) no le aplica.
 * Sin esto, "sin alergias" y "no ha llenado la sección" son indistinguibles (ambas tienen 0 filas).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('patient_section_declarations')) {
            return;
        }
        Schema::create('patient_section_declarations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('patient_id');
            $table->string('section', 40);
            $table->timestamp('declared_at')->nullable();
            $table->timestamps();
            $table->unique(['patient_id', 'section']);
            $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_section_declarations');
    }
};
