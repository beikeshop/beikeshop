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
        if (! Schema::hasTable('ai_user_settings')) {
            Schema::create('ai_user_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->comment('用户ID');
                $table->string('user_type', 20)->default('admin')->comment('用户类型：admin/admin_user');
                $table->string('key', 100)->comment('设置键名');
                $table->json('value')->nullable()->comment('设置值');
                $table->timestamps();

                $table->unique(['user_id', 'user_type', 'key'], 'ai_settings_user_key_unique');
                $table->index(['user_id', 'user_type'], 'ai_settings_user_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_user_settings');
    }
};
