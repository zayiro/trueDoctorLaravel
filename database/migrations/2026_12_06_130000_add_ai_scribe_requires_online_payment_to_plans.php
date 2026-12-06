<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Por plan: ¿el escriba con IA exige que la cita esté pagada en línea?
 * Por defecto 1 (sí), que es como ya funciona hoy. Poner 0 en un plan lo libera de esa condición.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('plans', 'ai_scribe_requires_online_payment')) {
            return;
        }
        Schema::table('plans', function (Blueprint $table) {
            $table->boolean('ai_scribe_requires_online_payment')->default(true)->after('ai_scribe_enabled');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('plans', 'ai_scribe_requires_online_payment')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->dropColumn('ai_scribe_requires_online_payment');
            });
        }
    }
};
