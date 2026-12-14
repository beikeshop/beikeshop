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
        if (! Schema::hasTable('ai_providers')) {
            Schema::create('ai_providers', function (Blueprint $table) {
                $table->id();
                $table->string('key', 50)->unique()->comment('提供商唯一标识，如 qwen/ollama');
                $table->string('name', 100)->comment('提供商显示名称');
                $table->string('driver', 50)->default('openai')->comment('驱动类型：openai/ollama/anthropic/gemini 等');
                $table->string('api_key', 500)->nullable()->comment('API Key（加密存储）');
                $table->string('api_url', 500)->nullable()->comment('API 基础 URL');
                $table->boolean('enabled')->default(true)->comment('是否启用');
                $table->integer('sort_order')->default(0)->comment('排序权重');
                $table->json('models')->nullable()->comment('可用模型列表 {"model_key":"Model Label"}');
                $table->json('extra')->nullable()->comment('额外配置参数');
                $table->timestamps();

                $table->index(['enabled', 'sort_order'], 'ai_providers_enabled_sort_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_providers');
    }
};
