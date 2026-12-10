<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * sms-salud: cada cuántas horas, como máximo, se avisa a los administradores de que ningún proveedor de SMS está enviando.
 * Se edita en la tabla settings, no en el .env.
 */
return new class extends Migration
{
    private const KEY = 'sms_outage_alert_hours';

    public function up(): void
    {
        if (!DB::table('settings')->where('key', self::KEY)->exists()) {
            DB::table('settings')->insert(['key' => self::KEY, 'value' => '6', 'group' => 'sms', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->where('key', self::KEY)->delete();
    }
};
