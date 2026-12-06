<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// publicaciones-topes: topes de forma de cada publicación por plan (fotos, videos y duración del video). Viven en la tabla plans.
// Los valores iniciales son los de siempre (6 fotos, 1 video, 90 segundos): ningún plan cambia de comportamiento.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (! Schema::hasColumn('plans', 'max_photos_per_publication')) {
                $table->unsignedTinyInteger('max_photos_per_publication')->default(6)->after('max_publication_videos_per_month');
            }
            if (! Schema::hasColumn('plans', 'max_videos_per_publication')) {
                $table->unsignedTinyInteger('max_videos_per_publication')->default(1)->after('max_photos_per_publication');
            }
            if (! Schema::hasColumn('plans', 'max_video_seconds')) {
                $table->unsignedSmallInteger('max_video_seconds')->default(90)->after('max_videos_per_publication');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            foreach (['max_video_seconds', 'max_videos_per_publication', 'max_photos_per_publication'] as $c) {
                if (Schema::hasColumn('plans', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
