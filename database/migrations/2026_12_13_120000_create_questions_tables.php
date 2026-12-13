<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Preguntas de pacientes a los médicos (fase 1: recibirlas y verificar el correo) y la autorización opcional de seguimiento.
 * El correo va cifrado; el token de seguimiento solo se guarda en hash. Las preguntas sin verificar se borran solas.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('questions')) {
            Schema::create('questions', function (Blueprint $table) {
                $table->id();
                $table->char('token_hash', 64)->unique();       // sha256 del enlace privado de la persona
                $table->unsignedBigInteger('specialty_id')->index();
                $table->text('body');
                $table->text('email');                           // cifrado
                $table->char('email_hash', 64)->index();         // para límites de envío, sin descifrar
                $table->char('ip_hash', 64)->nullable()->index();
                $table->string('status', 20)->default('unverified')->index(); // unverified | pending_review | …
                $table->timestamp('consent_terms_at')->nullable();
                $table->timestamp('consent_health_at')->nullable();
                $table->timestamp('followup_consent_at')->nullable(); // autorización opcional de seguimiento
                $table->string('consent_version', 20)->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->timestamp('expires_at')->nullable()->index(); // límite para confirmar el correo
                $table->timestamp('verification_sent_at')->nullable();
                $table->unsignedTinyInteger('resend_count')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('question_followups')) {
            Schema::create('question_followups', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('question_id')->nullable()->index(); // de dónde vino (puede borrarse la pregunta y quedar esto)
                $table->text('email');                           // cifrado
                $table->char('email_hash', 64)->unique();        // una fila por correo
                $table->unsignedBigInteger('specialty_id')->nullable();         // solo la especialidad; nunca el texto de la pregunta
                $table->timestamp('consent_at');
                $table->string('consent_version', 20)->nullable();
                $table->char('unsubscribe_hash', 64)->unique();  // sha256 del enlace de baja
                $table->timestamp('unsubscribed_at')->nullable();
                $table->unsignedTinyInteger('sent_count')->default(0);
                $table->timestamp('last_sent_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('question_followups');
        Schema::dropIfExists('questions');
    }
};
