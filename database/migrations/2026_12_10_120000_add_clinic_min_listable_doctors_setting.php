<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * clinica-min-medicos: mínimo de médicos aprobados y activos para que una clínica sea visible al público.
 * Antes era una constante en Clinic.php; ahora se edita en la tabla settings, no en el código ni en el .env.
 */
return new class extends Migration
{
    private const KEY = 'clinic_min_listable_doctors';

    public function up(): void
    {
        if (DB::table('settings')->where('key', self::KEY)->exists()) {
            return;
        }
        $group = DB::table('settings')->where('key', 'virtual_commission_clinic')->value('group') ?? 'general';
        DB::table('settings')->insert(['key' => self::KEY, 'value' => '3', 'group' => $group, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', self::KEY)->delete();
    }
};
