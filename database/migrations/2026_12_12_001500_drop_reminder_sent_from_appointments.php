<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * appointments.reminder_sent: bandera de un recordatorio por correo que ya no existe (lo reemplazó el recordatorio por SMS, que
 * guarda su estado en sus propios registros). Ningún código la leía ni la escribía y todas las citas la tenían en 0.
 *
 * Red de seguridad: si alguna cita tuviera un valor distinto de 0, NO se borra nada.
 * down(): la vuelve a crear igual que al principio (booleano, no nulo, por defecto 0).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('appointments', 'reminder_sent')) {
            return;
        }

        if (DB::table('appointments')->where('reminder_sent', '!=', 0)->exists()) {
            throw new RuntimeException('appointments.reminder_sent tiene valores distintos de 0: no se borra para no perder información.');
        }

        Schema::table('appointments', function (Blueprint $t) {
            $t->dropColumn('reminder_sent');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('appointments', 'reminder_sent')) {
            Schema::table('appointments', function (Blueprint $t) {
                $t->boolean('reminder_sent')->default(false);
            });
        }
    }
};
