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
        if (! Schema::hasTable('ai_workflows')) {
            Schema::create('ai_workflows', function (Blueprint $table) {
                $table->id();
                $table->string('workflow_id', 100)->unique();
                $table->string('name', 255);
                $table->json('definition');
                $table->string('status', 50)->default('pending')->index();
                $table->json('result')->nullable();
                $table->json('context')->nullable();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('trace_id', 100)->nullable()->index();
                $table->timestamps();

                $table->index(['status', 'created_at']);
                $table->index('updated_at');
            });
        }

        if (! Schema::hasTable('ai_workflow_steps')) {
            Schema::create('ai_workflow_steps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('workflow_id')->constrained('ai_workflows')->onDelete('cascade');
                $table->string('step_id', 100);
                $table->string('agent_id', 255);
                $table->string('status', 50)->default('pending');
                $table->json('input')->nullable();
                $table->json('output')->nullable();
                $table->text('error')->nullable();
                $table->integer('retry_count')->default(0);
                $table->float('duration_ms')->nullable();
                $table->timestamps();

                $table->index(['workflow_id', 'step_id']);
                $table->index(['workflow_id', 'status']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_workflow_steps');
        Schema::dropIfExists('ai_workflows');
    }
};
