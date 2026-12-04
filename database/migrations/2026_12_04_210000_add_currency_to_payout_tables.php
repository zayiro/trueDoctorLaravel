<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * latam-fase2a: la moneda de cada pago a médicos, lote y soporte de liquidación.
 * Todo lo existente queda en COP (el default). No se mezclan monedas en un mismo lote.
 */
return new class extends Migration
{
    private array $tables = ['doctor_payouts', 'payout_batches', 'payout_reports'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'currency')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->char('currency', 3)->default('COP');
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'currency')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('currency');
                });
            }
        }
    }
};
