<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de uso y costo del escriba con IA.
 *  - ai_rates: lo que cobra cada proveedor (editable: los precios cambian, no van en el código).
 *  - ai_scribe_runs: una fila por cada uso del escriba. Guarda las MEDIDAS (segundos de audio, tokens) y el costo estimado
 *    en ese momento; nunca el contenido de la consulta.
 */
return new class extends Migration
{
    /** Tarifas de partida en dólares. Son ESTIMADAS y conservadoras: verifícalas en la página de cada proveedor y corrígelas en ai_rates. */
    private const RATES = [
        ['deepgram', '', 'audio_minute', 0.007700, 'Transcripción de audio grabado, por minuto. Estimada: verifica en deepgram.com/pricing'],
        ['deepgram', '', 'diarization_minute', 0.002000, 'Separación de voces (modo consulta), por minuto. Estimada: verifica en deepgram.com/pricing'],
        ['deepseek', '', 'input_million_tokens', 0.300000, 'Texto que se le envía, por millón de tokens. Estimada: verifica en api-docs.deepseek.com'],
        ['deepseek', '', 'output_million_tokens', 1.200000, 'Texto que devuelve, por millón de tokens. Estimada: verifica en api-docs.deepseek.com'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ai_rates')) {
            Schema::create('ai_rates', function (Blueprint $t) {
                $t->id();
                $t->string('provider', 40);
                $t->string('model', 80)->default('');
                $t->string('unit', 40);
                $t->decimal('usd', 12, 6);
                $t->string('note', 255)->nullable();
                $t->timestamps();
                $t->unique(['provider', 'model', 'unit']);
            });
        }

        foreach (self::RATES as [$provider, $model, $unit, $usd, $note]) {
            if (! DB::table('ai_rates')->where(compact('provider', 'model', 'unit'))->exists()) {
                DB::table('ai_rates')->insert(compact('provider', 'model', 'unit', 'usd', 'note') + ['created_at' => now(), 'updated_at' => now()]);
            }
        }

        if (! Schema::hasTable('ai_scribe_runs')) {
            Schema::create('ai_scribe_runs', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('appointment_id')->nullable()->index();
                $t->unsignedBigInteger('doctor_id')->nullable()->index();
                $t->unsignedBigInteger('plan_id')->nullable()->index();
                $t->string('account_type', 10)->nullable();            // doctor | clinic: de quién es el cupo
                $t->unsignedBigInteger('account_id')->nullable();
                $t->string('modality', 12)->nullable();                // virtual | presential
                $t->boolean('paid_online')->nullable();
                $t->string('mode', 12)->nullable();                    // consultation | dictation
                $t->string('language', 8)->nullable();
                $t->string('status', 24);                              // ok | failed_transcription | failed_structuring
                $t->unsignedInteger('audio_seconds')->default(0);
                $t->boolean('diarized')->default(false);
                $t->string('transcription_provider', 40)->nullable();
                $t->string('transcription_model', 80)->nullable();
                $t->unsignedInteger('input_tokens')->default(0);
                $t->unsignedInteger('output_tokens')->default(0);
                $t->string('structuring_provider', 40)->nullable();
                $t->string('structuring_model', 80)->nullable();
                $t->decimal('cost_transcription_usd', 10, 6)->default(0);
                $t->decimal('cost_structuring_usd', 10, 6)->default(0);
                $t->decimal('cost_total_usd', 10, 6)->default(0);
                $t->string('job_token', 64)->nullable();
                $t->timestamp('created_at')->nullable()->index();
                $t->index(['account_type', 'account_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_scribe_runs');
        Schema::dropIfExists('ai_rates');
    }
};
