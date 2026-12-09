<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Registro de cada recordatorio de «completa tu perfil» puesto en cola (sirve para los topes y para no repetir). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('patient_profile_reminders')) {
            return;
        }
        Schema::create('patient_profile_reminders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('patient_id');
            $table->string('kind', 20); // periodic | pre_appointment
            $table->unsignedBigInteger('appointment_id')->nullable();
            $table->unsignedTinyInteger('percent')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['patient_id', 'kind', 'sent_at']);
            $table->index(['appointment_id', 'kind']);
            $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_profile_reminders');
    }
};
