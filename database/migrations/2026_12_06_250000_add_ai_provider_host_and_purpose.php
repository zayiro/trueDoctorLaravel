<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ai_providers: el servidor de la API (para detectar «sin crédito» en las respuestas) y para qué se usa el proveedor
 * (el texto del panel del admin). Antes estaban escritos a mano en AiCreditMonitor y DashboardController.
 */
return new class extends Migration
{
    private const DATA = [
        'anthropic' => ['api.anthropic.com', 'Análisis de piel y chat de salud con IA'],
        'openai'    => ['api.openai.com', 'Visión de exámenes médicos'],
        'deepseek'  => ['api.deepseek.com', 'Estructurar consultas (notas SOAP)'],
        'twilio'    => ['api.twilio.com', 'SMS y WhatsApp (confirmaciones y recordatorios)'],
        'deepgram'  => ['api.deepgram.com', 'Transcripción de las consultas'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ai_providers')) {
            return;
        }
        if (! Schema::hasColumn('ai_providers', 'api_host')) {
            Schema::table('ai_providers', function (Blueprint $t) {
                $t->string('api_host', 120)->nullable()->after('label');
                $t->string('purpose', 255)->nullable()->after('api_host');
            });
        }
        foreach (self::DATA as $key => [$host, $purpose]) {
            DB::table('ai_providers')->where('key', $key)->whereNull('api_host')->update(['api_host' => $host, 'purpose' => $purpose]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ai_providers') && Schema::hasColumn('ai_providers', 'api_host')) {
            Schema::table('ai_providers', fn (Blueprint $t) => $t->dropColumn(['api_host', 'purpose']));
        }
    }
};
