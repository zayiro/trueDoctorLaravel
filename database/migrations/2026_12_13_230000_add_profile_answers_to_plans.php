<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// preguntas-ficha: cuántas respuestas a preguntas de pacientes muestra la ficha pública del médico, según su plan (tabla plans, no .env).
// Valores de arranque solo al crear la columna: plan de pago = 5, gratuito = 1. Después se editan desde Administración → Planes.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plans') || Schema::hasColumn('plans', 'max_profile_answers')) {
            return;
        }

        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedTinyInteger('max_profile_answers')->default(1);
        });

        DB::table('plans')->where('price', '>', 0)->update(['max_profile_answers' => 5]);
    }

    public function down(): void
    {
        if (Schema::hasTable('plans') && Schema::hasColumn('plans', 'max_profile_answers')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->dropColumn('max_profile_answers');
            });
        }
    }
};
