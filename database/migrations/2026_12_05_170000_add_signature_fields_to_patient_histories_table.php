<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cuándo se firmó la historia y si fue fuera de la ventana de 3 horas.
 * Las historias firmadas antes de este cambio quedan con signed_at nulo (no se inventa una hora).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('patient_histories', function (Blueprint $table) {
            if (!Schema::hasColumn('patient_histories', 'signed_at')) {
                $table->timestamp('signed_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('patient_histories', 'signed_outside_window')) {
                $table->boolean('signed_outside_window')->default(false)->after('signed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('patient_histories', function (Blueprint $table) {
            foreach (['signed_outside_window', 'signed_at'] as $col) {
                if (Schema::hasColumn('patient_histories', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
