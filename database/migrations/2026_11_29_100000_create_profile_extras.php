<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase A del perfil público: datos extra que declara el profesional.
 *  - doctors/clinics.social_links (JSON), doctors.patient_types (JSON)
 *  - doctor_educations (formación)
 *  - doctor_insurance / clinic_insurance (seguros y EPS que atiende, contra el catálogo `insurances`)
 * Idempotente: cada paso comprueba si ya existe.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('doctors', 'social_links')) {
            Schema::table('doctors', function (Blueprint $t) {
                $t->json('social_links')->nullable();
            });
        }
        if (! Schema::hasColumn('doctors', 'patient_types')) {
            Schema::table('doctors', function (Blueprint $t) {
                $t->json('patient_types')->nullable();
            });
        }
        if (! Schema::hasColumn('clinics', 'social_links')) {
            Schema::table('clinics', function (Blueprint $t) {
                $t->json('social_links')->nullable();
            });
        }

        if (! Schema::hasTable('doctor_educations')) {
            Schema::create('doctor_educations', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('doctor_id')->index();
                $t->string('type', 30)->default('curso');
                $t->string('title', 120);
                $t->string('institution', 120)->nullable();
                $t->unsignedSmallInteger('year')->nullable();
                $t->unsignedTinyInteger('sort')->default(0);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('doctor_insurance')) {
            Schema::create('doctor_insurance', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('doctor_id');
                $t->unsignedBigInteger('insurance_id');
                $t->timestamps();
                $t->unique(['doctor_id', 'insurance_id']);
            });
        }

        if (! Schema::hasTable('clinic_insurance')) {
            Schema::create('clinic_insurance', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('clinic_id');
                $t->unsignedBigInteger('insurance_id');
                $t->timestamps();
                $t->unique(['clinic_id', 'insurance_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_insurance');
        Schema::dropIfExists('doctor_insurance');
        Schema::dropIfExists('doctor_educations');

        if (Schema::hasColumn('clinics', 'social_links')) {
            Schema::table('clinics', function (Blueprint $t) {
                $t->dropColumn('social_links');
            });
        }
        foreach (['patient_types', 'social_links'] as $col) {
            if (Schema::hasColumn('doctors', $col)) {
                Schema::table('doctors', function (Blueprint $t) use ($col) {
                    $t->dropColumn($col);
                });
            }
        }
    }
};
