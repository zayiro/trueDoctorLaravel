<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * LATAM · Fase 1 (base invisible). Solo AGREGA; no cambia ni borra datos existentes.
 *  - Tabla countries: país → moneda, indicativo, zona horaria, proveedor de pagos y método de verificación.
 *  - appointments: moneda del precio pactado, país de atención, país del paciente y zona horaria (foto al reservar).
 *  - patients.country_code.
 *  - doctor_settings / clinic_settings: zona horaria (junto a la moneda que ya tienen).
 * Todo lo existente queda como Colombia: CO, COP, America/Bogota.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('countries')) {
            Schema::create('countries', function (Blueprint $table) {
                $table->id();
                $table->char('iso2', 2)->unique();
                $table->string('name', 80);
                $table->string('phone_prefix', 6);
                $table->char('currency', 3)->nullable();
                $table->string('timezone', 40)->nullable();
                $table->string('payment_provider', 20)->nullable();
                $table->string('professional_verification', 20)->nullable(); // rethus | manual
                $table->boolean('accepts_professionals')->default(false);     // pueden registrarse médicos y clínicas
                $table->boolean('accepts_patients')->default(true);           // pueden reservar pacientes de ese país
                $table->unsignedSmallInteger('sort')->default(100);
                $table->timestamps();
            });
        }

        $now = now();
        $rows = [
            ['CO', 'Colombia',  '+57',  'COP', 'America/Bogota',  'wompi', 'rethus', 1, 1, 10],
            ['PA', 'Panamá',    '+507', 'USD', 'America/Panama',  null,    'manual', 0, 1, 20],
            ['AR', 'Argentina', '+54',  null,  null,              null,    null,     0, 1, 100],
            ['BO', 'Bolivia',   '+591', null,  null,              null,    null,     0, 1, 101],
            ['BR', 'Brasil',    '+55',  null,  null,              null,    null,     0, 1, 102],
            ['CL', 'Chile',     '+56',  null,  null,              null,    null,     0, 1, 103],
            ['EC', 'Ecuador',   '+593', null,  null,              null,    null,     0, 1, 104],
            ['PY', 'Paraguay',  '+595', null,  null,              null,    null,     0, 1, 105],
            ['PE', 'Perú',      '+51',  null,  null,              null,    null,     0, 1, 106],
            ['UY', 'Uruguay',   '+598', null,  null,              null,    null,     0, 1, 107],
            ['VE', 'Venezuela', '+58',  null,  null,              null,    null,     0, 1, 108],
        ];
        // insertOrIgnore: si se vuelve a correr, no pisa lo que se haya editado a mano.
        DB::table('countries')->insertOrIgnore(array_map(fn ($r) => [
            'iso2' => $r[0], 'name' => $r[1], 'phone_prefix' => $r[2], 'currency' => $r[3], 'timezone' => $r[4],
            'payment_provider' => $r[5], 'professional_verification' => $r[6],
            'accepts_professionals' => $r[7], 'accepts_patients' => $r[8], 'sort' => $r[9],
            'created_at' => $now, 'updated_at' => $now,
        ], $rows));

        // Citas: foto del momento de la reserva. Las existentes toman el valor por defecto (Colombia).
        Schema::table('appointments', function (Blueprint $table) {
            if (! Schema::hasColumn('appointments', 'currency')) {
                $table->char('currency', 3)->default('COP');
            }
            if (! Schema::hasColumn('appointments', 'provider_country')) {
                $table->char('provider_country', 2)->default('CO');
            }
            if (! Schema::hasColumn('appointments', 'patient_country')) {
                $table->char('patient_country', 2)->default('CO');
            }
            if (! Schema::hasColumn('appointments', 'timezone')) {
                $table->string('timezone', 40)->default('America/Bogota');
            }
        });

        // Paciente: país (opcional; se deduce del indicativo del teléfono).
        if (! Schema::hasColumn('patients', 'country_code')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->char('country_code', 2)->nullable();
            });
        }
        DB::table('patients')->whereNull('country_code')->update(['country_code' => 'CO']);

        // Configuración de médico y clínica: zona horaria junto a la moneda.
        foreach (['doctor_settings', 'clinic_settings'] as $t) {
            if (! Schema::hasColumn($t, 'timezone')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->string('timezone', 40)->default('America/Bogota');
                });
            }
        }
    }

    /** Quita solo lo agregado. */
    public function down(): void
    {
        foreach (['doctor_settings', 'clinic_settings'] as $t) {
            if (Schema::hasColumn($t, 'timezone')) {
                Schema::table($t, fn (Blueprint $table) => $table->dropColumn('timezone'));
            }
        }
        if (Schema::hasColumn('patients', 'country_code')) {
            Schema::table('patients', fn (Blueprint $table) => $table->dropColumn('country_code'));
        }
        foreach (['currency', 'provider_country', 'patient_country', 'timezone'] as $c) {
            if (Schema::hasColumn('appointments', $c)) {
                Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn($c));
            }
        }
        Schema::dropIfExists('countries');
    }
};
