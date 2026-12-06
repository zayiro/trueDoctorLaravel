<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// publicaciones-pesos: peso máximo de cada foto y de cada video, por plan (galería y publicaciones). Viven en la tabla plans.
// Los valores iniciales son los de config/media.php (5 MB y 30 MB): ningún plan cambia de comportamiento.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (! Schema::hasColumn('plans', 'max_image_mb')) {
                $table->unsignedSmallInteger('max_image_mb')->default(5)->after('max_video_seconds');
            }
            if (! Schema::hasColumn('plans', 'max_video_mb')) {
                $table->unsignedSmallInteger('max_video_mb')->default(30)->after('max_image_mb');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            foreach (['max_video_mb', 'max_image_mb'] as $c) {
                if (Schema::hasColumn('plans', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
