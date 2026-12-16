<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('doctor_contact_messages')) {
            Schema::create('doctor_contact_messages', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('doctor_id')->index();
                $t->string('client_name', 100);
                $t->string('client_email', 150);
                $t->string('client_phone', 30)->nullable();
                $t->text('message');
                $t->string('status', 12)->default('pending')->index();   // pending | approved (descartar = borrar la fila)
                $t->unsignedBigInteger('approved_by')->nullable();
                $t->timestamp('approved_at')->nullable();
                $t->timestamp('mailed_at')->nullable();                   // ya se envió al correo del médico
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_contact_messages');
    }
};
