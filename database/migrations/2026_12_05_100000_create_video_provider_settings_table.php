<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Proveedor de videollamada activo para las citas NUEVAS. Una sola fila.
 *   provider = 'zoom_video_sdk' → salas del Zoom Video SDK (sin límite de consultas simultáneas).
 * (zoom-limpio: las reuniones clásicas de Zoom ya no existen; el valor por defecto es el SDK.)
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('video_provider_settings')) {
            Schema::create('video_provider_settings', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 40)->default('zoom_video_sdk');
                $table->timestamps();
            });
        }

        if (DB::table('video_provider_settings')->count() === 0) {
            DB::table('video_provider_settings')->insert([
                'provider'   => 'zoom_video_sdk',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('video_provider_settings');
    }
};
