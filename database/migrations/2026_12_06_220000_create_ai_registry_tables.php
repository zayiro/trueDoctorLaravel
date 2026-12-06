<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de proveedores de IA y ajustes del escriba. Se siembra con los valores que hoy ya están en uso
 * (config/ai.php), de modo que al instalarlo nada cambia: el comportamiento solo cambia cuando se edita la tabla.
 * Las API keys NO se guardan aquí: siguen en .env / config.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_providers')) {
            Schema::create('ai_providers', function (Blueprint $t) {
                $t->id();
                $t->string('key', 30)->unique();              // deepgram | deepseek | openai | anthropic | twilio
                $t->string('label', 60);
                $t->json('capabilities')->nullable();          // transcription | structuring | vision | sms
                $t->boolean('enabled')->default(true);
                $t->boolean('credit_check')->default(true);    // ¿se consulta/avisa su saldo?
                $t->unsignedSmallInteger('sort')->default(0);
                $t->timestamps();
            });
        }

        $now = now();
        $rows = [
            ['deepseek', 'DeepSeek', ['structuring'], 1],
            ['anthropic', 'Claude (Anthropic)', ['vision'], 2],
            ['openai', 'OpenAI', ['vision', 'structuring'], 3],
            ['twilio', 'Twilio', ['sms'], 4],
            ['deepgram', 'Deepgram', ['transcription'], 5],
        ];
        foreach ($rows as [$key, $label, $caps, $sort]) {
            DB::table('ai_providers')->insertOrIgnore([
                'key' => $key, 'label' => $label, 'capabilities' => json_encode($caps),
                'enabled' => 1, 'credit_check' => 1, 'sort' => $sort, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        if (! Schema::hasTable('ai_scribe_settings')) {
            Schema::create('ai_scribe_settings', function (Blueprint $t) {
                $t->id();
                $t->string('transcription_provider', 30)->default('deepgram');
                $t->string('structuring_provider', 30)->default('deepseek');
                $t->string('structuring_model', 60)->nullable();   // null = el de config/ai.php
                $t->json('transcription_models')->nullable();     // idioma => modelo ("*" = por defecto)
                $t->string('default_language', 10)->default('es');
                $t->timestamps();
            });
        }

        if (DB::table('ai_scribe_settings')->count() === 0) {
            $model = (string) config('ai.transcription.deepgram.model', 'nova-2-medical');
            $lang = (string) config('ai.transcription.deepgram.language', 'es');
            DB::table('ai_scribe_settings')->insert([
                'transcription_provider' => (string) config('ai.transcription.driver', 'deepgram'),
                'structuring_provider' => (string) config('ai.scribe.driver', 'deepseek'),
                'structuring_model' => null,
                // Hoy el mismo modelo para todo: sembrado igual a lo vigente, para no cambiar nada al instalar.
                'transcription_models' => json_encode(['*' => $model, $lang => $model]),
                'default_language' => $lang,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_scribe_settings');
        Schema::dropIfExists('ai_providers');
    }
};
