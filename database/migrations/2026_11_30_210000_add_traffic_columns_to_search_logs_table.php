<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// metricastrafico: cada búsqueda guarda con qué navegador entró, desde qué tipo de dispositivo y si fue persona, sospechosa o robot.
// Las filas anteriores quedan como «unknown» (sin clasificar). Solo agrega columnas: no toca ni borra datos.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('search_logs', 'user_agent')) {
            Schema::table('search_logs', function (Blueprint $table) {
                $table->string('user_agent', 255)->nullable()->after('ip_address');
            });
        }
        if (!Schema::hasColumn('search_logs', 'device')) {
            Schema::table('search_logs', function (Blueprint $table) {
                $table->string('device', 10)->nullable()->after('user_agent');
            });
        }
        if (!Schema::hasColumn('search_logs', 'traffic')) {
            Schema::table('search_logs', function (Blueprint $table) {
                $table->string('traffic', 10)->default('unknown')->after('device')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('search_logs', 'traffic')) {
            Schema::table('search_logs', function (Blueprint $table) {
                $table->dropIndex(['traffic']);
                $table->dropColumn('traffic');
            });
        }
        foreach (['device', 'user_agent'] as $col) {
            if (Schema::hasColumn('search_logs', $col)) {
                Schema::table('search_logs', function (Blueprint $table) use ($col) {
                    $table->dropColumn($col);
                });
            }
        }
    }
};
