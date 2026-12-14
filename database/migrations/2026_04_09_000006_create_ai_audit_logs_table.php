<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ai_audit_logs')) {
            Schema::create('ai_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('action', 100)->index();
                $table->string('resource_type', 100)->nullable();
                $table->string('resource_id', 100)->nullable();
                $table->json('params')->nullable();
                $table->json('result')->nullable();
                $table->string('status', 50)->default('success');
                $table->text('error')->nullable();
                $table->ipAddress('ip_address')->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->string('trace_id', 100)->nullable()->index();
                $table->timestamp('created_at')->index();

                $table->index(['user_id', 'action', 'created_at']);
                $table->index(['resource_type', 'resource_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_audit_logs');
    }
};
