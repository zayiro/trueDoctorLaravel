<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Tarifas (USD por millón de tokens) de los modelos que pueden generar el informe. Son ESTIMADAS: se corrigen en la tabla ai_rates. */
return new class extends Migration
{
    private const ROWS = [
        ['openai',    'gpt-4o',            'input_million_tokens',  2.50,  'Texto que se le envía, por millón de tokens. Estimada: verifica en openai.com/api/pricing'],
        ['openai',    'gpt-4o',            'output_million_tokens', 10.00, 'Texto que devuelve, por millón de tokens. Estimada: verifica en openai.com/api/pricing'],
        ['anthropic', 'claude-sonnet-5-5', 'input_million_tokens',  3.00,  'Texto que se le envía, por millón de tokens. Estimada: verifica en anthropic.com/pricing'],
        ['anthropic', 'claude-sonnet-5-5', 'output_million_tokens', 15.00, 'Texto que devuelve, por millón de tokens. Estimada: verifica en anthropic.com/pricing'],
    ];

    public function up(): void
    {
        foreach (self::ROWS as [$provider, $model, $unit, $usd, $note]) {
            $exists = DB::table('ai_rates')->where('provider', $provider)->where('model', $model)->where('unit', $unit)->exists();
            if (!$exists) {
                DB::table('ai_rates')->insert(['provider' => $provider, 'model' => $model, 'unit' => $unit, 'usd' => $usd, 'note' => $note, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::ROWS as [$provider, $model, $unit]) {
            DB::table('ai_rates')->where('provider', $provider)->where('model', $model)->where('unit', $unit)->delete();
        }
    }
};
