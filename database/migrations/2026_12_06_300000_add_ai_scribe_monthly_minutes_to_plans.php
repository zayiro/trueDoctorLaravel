<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Por plan: tope de minutos de audio del escriba con IA por mes calendario (hora de Bogotá).
 * 0 = sin tope (como funciona hoy). Se edita desde el panel de planes del administrador.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('plans', 'ai_scribe_monthly_minutes')) {
            return;
        }
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedInteger('ai_scribe_monthly_minutes')->default(0)->after('ai_scribe_enabled');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('plans', 'ai_scribe_monthly_minutes')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->dropColumn('ai_scribe_monthly_minutes');
            });
        }
    }
};
