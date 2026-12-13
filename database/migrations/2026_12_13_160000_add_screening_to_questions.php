<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('questions') || Schema::hasColumn('questions', 'ai_verdict')) {
            return;
        }

        Schema::table('questions', function (Blueprint $table) {
            $table->string('urgency', 10)->nullable()->after('status');
            $table->string('ai_verdict', 10)->nullable()->after('urgency');
            $table->json('ai_reasons')->nullable()->after('ai_verdict');
            $table->string('ai_model', 60)->nullable()->after('ai_reasons');
            $table->timestamp('filtered_at')->nullable()->after('ai_model');
            $table->unsignedBigInteger('moderated_by')->nullable()->after('filtered_at');
            $table->timestamp('moderated_at')->nullable()->after('moderated_by');
            $table->string('reject_reason', 500)->nullable()->after('moderated_at');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('questions') || ! Schema::hasColumn('questions', 'ai_verdict')) {
            return;
        }

        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['urgency', 'ai_verdict', 'ai_reasons', 'ai_model', 'filtered_at', 'moderated_by', 'moderated_at', 'reject_reason']);
        });
    }
};
