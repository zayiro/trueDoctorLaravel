<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * cortesia-gold: qué plan se regala a cada tipo de cuenta (slug del plan). Se edita en la tabla settings, no en el .env.
 */
return new class extends Migration
{
    private const KEYS = [
        'courtesy_plan_doctor' => 'gold',
        'courtesy_plan_clinic' => 'clinic_gold',
    ];

    public function up(): void
    {
        foreach (self::KEYS as $key => $slug) {
            if (!DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'value' => $slug, 'group' => 'plans', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_keys(self::KEYS))->delete();
    }
};
