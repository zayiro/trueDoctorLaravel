<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quién formuló cada medicamento y en qué cita.
 *   appointment_id / doctor_id nulos = el medicamento lo registró el propio paciente (o es anterior a este cambio).
 *   con doctor_id = lo formuló ese médico durante esa consulta.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('patient_medications', function (Blueprint $table) {
            if (!Schema::hasColumn('patient_medications', 'appointment_id')) {
                $table->unsignedBigInteger('appointment_id')->nullable()->after('patient_id')->index();
            }
            if (!Schema::hasColumn('patient_medications', 'doctor_id')) {
                $table->unsignedBigInteger('doctor_id')->nullable()->after('appointment_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('patient_medications', function (Blueprint $table) {
            foreach (['doctor_id', 'appointment_id'] as $col) {
                if (Schema::hasColumn('patient_medications', $col)) {
                    $table->dropIndex([$col]);
                    $table->dropColumn($col);
                }
            }
        });
    }
};
