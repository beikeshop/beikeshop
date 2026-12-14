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
        if (! Schema::hasTable('ai_prompts')) {
            Schema::create('ai_prompts', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255)->index();
                $table->string('version', 50);
                $table->text('content');
                $table->json('variables')->nullable();
                $table->json('metadata')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable();
                $table->timestamps();

                $table->unique(['name', 'version']);
                $table->index(['name', 'is_active']);
            });
        }

        if (! Schema::hasTable('ai_prompt_ab_tests')) {
            Schema::create('ai_prompt_ab_tests', function (Blueprint $table) {
                $table->id();
                $table->string('experiment_id', 100)->unique();
                $table->string('prompt_name', 255)->index();
                $table->string('variant_a_version', 50);
                $table->string('variant_b_version', 50);
                $table->float('traffic_split')->default(0.5);
                $table->string('status', 50)->default('running');
                $table->json('metrics')->nullable();
                $table->timestamp('started_at');
                $table->timestamp('ended_at')->nullable();
                $table->timestamps();

                $table->index(['prompt_name', 'status']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_prompt_ab_tests');
        Schema::dropIfExists('ai_prompts');
    }
};
