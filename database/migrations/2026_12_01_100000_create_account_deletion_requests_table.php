<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('account_deletion_requests')) {
            return;
        }

        Schema::create('account_deletion_requests', function (Blueprint $table) {
            $table->id();
            // Si la cuenta se elimina, la solicitud se conserva como constancia (user_id queda en NULL).
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('role', 20)->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | cancelled | executed | closed
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_deletion_requests');
    }
};
