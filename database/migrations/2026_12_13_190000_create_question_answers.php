<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('questions') || Schema::hasTable('question_answers')) {
            return;
        }

        Schema::create('question_answers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('question_id')->index();
            $table->unsignedBigInteger('doctor_id')->nullable()->index();   // null = médico borrado (datos personales retirados)
            $table->string('doctor_name', 120);                              // nombre al responder («Dra. Ana Pérez»); se anonimiza si el médico borra su cuenta
            $table->string('doctor_specialty', 120)->nullable();
            $table->text('body');
            $table->string('status', 12)->default('published')->index();    // published | hidden
            $table->timestamp('published_at')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->unsignedBigInteger('hidden_by')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();

            $table->unique(['question_id', 'doctor_id']);                    // un médico responde una vez por pregunta
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->text('email')->nullable()->change();                     // se borra al cerrar la ventana de avisos
            $table->text('access_token')->nullable()->after('token_hash');   // enlace privado cifrado (para reenviarlo en los avisos)
            $table->timestamp('doctors_notified_at')->nullable();
            $table->timestamp('first_answer_at')->nullable();
            $table->timestamp('answers_notified_at')->nullable();
            $table->timestamp('window_closed_at')->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('questions') && Schema::hasColumn('questions', 'access_token')) {
            Schema::table('questions', function (Blueprint $table) {
                $table->dropColumn(['access_token', 'doctors_notified_at', 'first_answer_at', 'answers_notified_at', 'window_closed_at']);
            });
        }

        Schema::dropIfExists('question_answers');
    }
};
