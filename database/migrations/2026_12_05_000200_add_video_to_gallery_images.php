<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// galeria-video: la galería acepta videos además de fotos. Las filas existentes quedan como 'image'.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_images', function (Blueprint $table) {
            if (! Schema::hasColumn('gallery_images', 'type')) {
                $table->string('type', 10)->default('image')->after('path');
            }
            if (! Schema::hasColumn('gallery_images', 'mime')) {
                $table->string('mime', 100)->nullable()->after('type');
            }
            if (! Schema::hasColumn('gallery_images', 'size')) {
                $table->unsignedBigInteger('size')->nullable()->after('mime');
            }
        });
    }

    public function down(): void
    {
        Schema::table('gallery_images', function (Blueprint $table) {
            foreach (['size', 'mime', 'type'] as $c) {
                if (Schema::hasColumn('gallery_images', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
