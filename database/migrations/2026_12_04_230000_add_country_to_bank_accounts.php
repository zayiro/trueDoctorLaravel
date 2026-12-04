<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * latam-fase4c: la cuenta de pago sabe de qué país es (country_code) y el tipo de documento del titular deja de ser
 * solo CC/NIT/CE. Todo es aditivo: las cuentas que ya existen quedan como Colombia y con el mismo tipo de documento.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bank_accounts')) {
            return;
        }

        // id_type: de enum('CC','NIT','CE') a texto corto, conservando si admite nulos y su valor por defecto.
        $col = DB::selectOne("SHOW COLUMNS FROM bank_accounts LIKE 'id_type'");
        if ($col && stripos((string) $col->Type, 'enum') === 0) {
            $null = strtoupper((string) $col->Null) === 'YES' ? 'NULL' : 'NOT NULL';
            $def  = $col->Default !== null ? " DEFAULT '" . str_replace("'", "''", (string) $col->Default) . "'" : '';
            DB::statement("ALTER TABLE bank_accounts MODIFY id_type VARCHAR(10) {$null}{$def}");
        }

        if (! Schema::hasColumn('bank_accounts', 'country_code')) {
            Schema::table('bank_accounts', function ($t) {
                $t->char('country_code', 2)->nullable()->after('id_type');
            });
        }

        DB::table('bank_accounts')->whereNull('country_code')->update(['country_code' => 'CO']);
    }

    public function down(): void
    {
        if (Schema::hasTable('bank_accounts') && Schema::hasColumn('bank_accounts', 'country_code')) {
            Schema::table('bank_accounts', function ($t) {
                $t->dropColumn('country_code');
            });
        }
    }
};
