<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('ai_providers') || DB::table('ai_providers')->where('key', 'openai')->exists()) {
            return;
        }

        DB::table('ai_providers')->insert([
            'key' => 'openai',
            'name' => 'OpenAI',
            'driver' => 'openai',
            'protocol' => 'openai_chat_completions',
            'api_key' => null,
            'api_url' => 'https://api.openai.com/v1',
            'enabled' => true,
            'sort_order' => 50,
            'models' => json_encode([]),
            'extra' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (Schema::hasTable('ai_providers')) {
            DB::table('ai_providers')->where('key', 'openai')->delete();
        }
    }
};
