<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// galeria-video: tope de la galería por plan. Plan de pago (precio > 0): 20 archivos; gratis: 5. Máximo 2 videos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (! Schema::hasColumn('plans', 'max_gallery_files')) {
                $table->unsignedSmallInteger('max_gallery_files')->nullable()->after('max_patients_list');
            }
            if (! Schema::hasColumn('plans', 'max_gallery_videos')) {
                $table->unsignedSmallInteger('max_gallery_videos')->nullable()->after('max_gallery_files');
            }
        });

        // Valor inicial de cada plan (solo donde aún no hay valor, así se puede repetir sin pisar cambios).
        DB::table('plans')->whereNull('max_gallery_files')->where('price', '>', 0)->update(['max_gallery_files' => 20]);
        DB::table('plans')->whereNull('max_gallery_files')->update(['max_gallery_files' => 5]);
        DB::table('plans')->whereNull('max_gallery_videos')->update(['max_gallery_videos' => 2]);
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            foreach (['max_gallery_videos', 'max_gallery_files'] as $c) {
                if (Schema::hasColumn('plans', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
