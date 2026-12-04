<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('doctor_ai_chats')) {
            Schema::create('doctor_ai_chats', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('appointment_id')->unique();
                $t->unsignedBigInteger('doctor_id')->index();
                $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->string('tier', 8)->default('free');
                $t->unsignedSmallInteger('user_message_count')->default(0);
                $t->unsignedTinyInteger('offtopic_count')->default(0);
                $t->unsignedInteger('tokens_in')->default(0);
                $t->unsignedInteger('tokens_out')->default(0);
                $t->string('model', 60)->nullable();
                $t->timestamp('purge_at')->nullable()->index();
                $t->timestamp('purged_at')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('doctor_ai_messages')) {
            Schema::create('doctor_ai_messages', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('doctor_ai_chat_id')->index();
                $t->string('role', 12);
                $t->string('kind', 16)->nullable();
                $t->text('content');
                $t->boolean('counted')->default(false);
                $t->boolean('off_topic')->default(false);
                $t->string('model', 60)->nullable();
                $t->unsignedInteger('tokens_in')->default(0);
                $t->unsignedInteger('tokens_out')->default(0);
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_ai_messages');
        Schema::dropIfExists('doctor_ai_chats');
    }
};
