<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// publicaciones-base: tope de publicaciones por plan (se guarda en la tabla plans, no en .env).
// Plan de pago (precio > 0): 10 publicaciones al mes y hasta 4 videos al mes. Gratis: 2 publicaciones y sin videos.
return new class extends Migration
{
    public function up(): void
    {
        $added = false;

        Schema::table('plans', function (Blueprint $table) use (&$added) {
            if (! Schema::hasColumn('plans', 'max_publications_per_month')) {
                $table->unsignedSmallInteger('max_publications_per_month')->default(2)->after('max_gallery_videos');
                $added = true;
            }
            if (! Schema::hasColumn('plans', 'max_publication_videos_per_month')) {
                $table->unsignedSmallInteger('max_publication_videos_per_month')->default(0)->after('max_publications_per_month');
                $added = true;
            }
        });

        // Valores iniciales solo cuando se crean las columnas (así no se pisan cambios hechos después).
        if ($added) {
            DB::table('plans')->where('price', '>', 0)->update([
                'max_publications_per_month' => 10,
                'max_publication_videos_per_month' => 4,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            foreach (['max_publication_videos_per_month', 'max_publications_per_month'] as $c) {
                if (Schema::hasColumn('plans', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
