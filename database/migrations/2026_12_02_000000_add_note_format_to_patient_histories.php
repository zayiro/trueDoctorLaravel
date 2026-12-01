<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formatos de nota clínica: cada nota guarda con qué formato se escribió.
 * Aditiva y segura: las notas existentes quedan como 'soap' (valor por defecto) y las 4 columnas SOAP no cambian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patient_histories', function (Blueprint $table) {
            if (! Schema::hasColumn('patient_histories', 'note_format')) {
                $table->string('note_format', 30)->default('soap');
            }
            if (! Schema::hasColumn('patient_histories', 'note_format_version')) {
                $table->unsignedSmallInteger('note_format_version')->default(1);
            }
            if (! Schema::hasColumn('patient_histories', 'note_data')) {
                $table->json('note_data')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('patient_histories', function (Blueprint $table) {
            foreach (['note_data', 'note_format_version', 'note_format'] as $col) {
                if (Schema::hasColumn('patient_histories', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
