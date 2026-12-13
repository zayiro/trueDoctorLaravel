<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_messages')) {
            Schema::create('admin_messages', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('admin_id')->nullable()->index();
                $t->string('audience', 20);                       // user | all | doctor | clinic | patient
                $t->unsignedBigInteger('target_user_id')->nullable()->index();
                $t->string('subject', 150);
                $t->text('body');
                $t->unsignedInteger('total')->default(0);
                $t->unsignedInteger('sent_count')->default(0);
                $t->unsignedInteger('failed_count')->default(0);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('admin_message_recipients')) {
            Schema::create('admin_message_recipients', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('admin_message_id');
                $t->unsignedBigInteger('user_id');
                $t->string('status', 12)->default('pending');     // pending | sent | failed
                $t->string('error', 120)->nullable();             // solo el tipo de error, nunca datos de la persona
                $t->timestamp('notified_at')->nullable();         // ya se creó su notificación dentro de la cuenta
                $t->timestamp('mailed_at')->nullable();           // ya se envió su correo
                $t->timestamp('sent_at')->nullable();
                $t->timestamps();
                $t->unique(['admin_message_id', 'user_id']);
                $t->index('status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_message_recipients');
        Schema::dropIfExists('admin_messages');
    }
};
