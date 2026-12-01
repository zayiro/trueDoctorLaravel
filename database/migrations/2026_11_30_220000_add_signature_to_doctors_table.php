<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            // Firma electrónica del médico (imagen PNG en el disco privado). La huella permite saber con cuál firma se emitió cada certificado.
            if (!Schema::hasColumn('doctors', 'signature_path')) {
                $table->string('signature_path', 255)->nullable();
            }
            if (!Schema::hasColumn('doctors', 'signature_hash')) {
                $table->string('signature_hash', 64)->nullable();
            }
            if (!Schema::hasColumn('doctors', 'signature_updated_at')) {
                $table->timestamp('signature_updated_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            foreach (['signature_path', 'signature_hash', 'signature_updated_at'] as $col) {
                if (Schema::hasColumn('doctors', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
