<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «Atiendo en festivos»: por médico y por clínica. Apagado (por defecto) = los festivos no se ofrecen, como siempre.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['doctor_settings', 'clinic_settings'] as $table) {
            if (!Schema::hasColumn($table, 'attends_holidays')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->boolean('attends_holidays')->default(false);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['doctor_settings', 'clinic_settings'] as $table) {
            if (Schema::hasColumn($table, 'attends_holidays')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('attends_holidays');
                });
            }
        }
    }
};
