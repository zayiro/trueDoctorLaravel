<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** El paciente pidió no recibir más recordatorios de perfil (enlace de baja del correo). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('patients', 'profile_reminders_unsubscribed_at')) {
            return;
        }
        Schema::table('patients', function (Blueprint $table) {
            $table->timestamp('profile_reminders_unsubscribed_at')->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('patients', 'profile_reminders_unsubscribed_at')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->dropColumn('profile_reminders_unsubscribed_at');
            });
        }
    }
};
