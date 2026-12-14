<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 在 settings 表中添加 AI Chat 配置
        DB::table('settings')->updateOrInsert(
            [
                'type' => 'system',
                'space' => 'base',
                'name' => 'ai_chat_enabled',
            ],
            [
                'value' => '1',
                'updated_at' => now(),
            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('settings')
            ->where('type', 'system')
            ->where('space', 'base')
            ->where('name', 'ai_chat_enabled')
            ->delete();
    }
};
