<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Preguntas y respuestas pasa a Claude Haiku 5.5 por defecto y las tarifas de Anthropic quedan al día.
 * - Ajuste guardado: solo cambia si todavía vale Sonnet 5.5 (si el admin eligió otra cosa, no se toca).
 * - ai_rates: agrega Haiku 5.5 si falta; Sonnet 5.5 pasa de 3/15 (estimada) a 2/10 (oficial) solo si todavía tiene los valores sembrados.
 */
return new class extends Migration
{
    private const SONNET = 'claude-sonnet-5-5';
    private const HAIKU = 'claude-haiku-5-5';
    private const NOTE_HAIKU = 'Tarifa oficial de Anthropic (hasta 100 000 tokens por petición). Verifica en anthropic.com/pricing';
    private const NOTE_SONNET = 'Tarifa oficial de Anthropic. Verifica en anthropic.com/pricing';

    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')->where('key', 'questions_ai_model')->where('value', self::SONNET)->update(['value' => self::HAIKU]);
        }

        if (! Schema::hasTable('ai_rates')) {
            return;
        }

        foreach ([['input_million_tokens', 0.10], ['output_million_tokens', 0.50]] as [$unit, $usd]) {
            $exists = DB::table('ai_rates')->where('provider', 'anthropic')->where('model', self::HAIKU)->where('unit', $unit)->exists();
            if (! $exists) {
                DB::table('ai_rates')->insert([
                    'provider' => 'anthropic', 'model' => self::HAIKU, 'unit' => $unit, 'usd' => $usd,
                    'note' => self::NOTE_HAIKU, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        foreach ([['input_million_tokens', 3.0, 2.0], ['output_million_tokens', 15.0, 10.0]] as [$unit, $old, $new]) {
            DB::table('ai_rates')->where('provider', 'anthropic')->where('model', self::SONNET)->where('unit', $unit)->where('usd', $old)
                ->update(['usd' => $new, 'note' => self::NOTE_SONNET, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')->where('key', 'questions_ai_model')->where('value', self::HAIKU)->update(['value' => self::SONNET]);
        }

        if (! Schema::hasTable('ai_rates')) {
            return;
        }

        DB::table('ai_rates')->where('provider', 'anthropic')->where('model', self::HAIKU)->where('note', self::NOTE_HAIKU)->delete();

        foreach ([['input_million_tokens', 2.0, 3.0], ['output_million_tokens', 10.0, 15.0]] as [$unit, $now, $old]) {
            DB::table('ai_rates')->where('provider', 'anthropic')->where('model', self::SONNET)->where('unit', $unit)->where('usd', $now)->where('note', self::NOTE_SONNET)
                ->update(['usd' => $old, 'updated_at' => now()]);
        }
    }
};
