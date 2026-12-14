<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_mcp_api_keys', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment('API Key 名称');
            $table->string('key', 64)->unique()->comment('API Key');
            $table->string('secret', 128)->nullable()->comment('API Secret');
            $table->json('allowed_tools')->nullable()->comment('允许的工具列表');
            $table->integer('rate_limit')->default(100)->comment('每分钟请求限制');
            $table->boolean('is_active')->default(true)->comment('是否启用');
            $table->timestamp('last_used_at')->nullable()->comment('最后使用时间');
            $table->timestamp('expires_at')->nullable()->comment('过期时间');
            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_mcp_api_keys');
    }
};