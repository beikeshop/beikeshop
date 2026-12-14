<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('ai_providers')) {
            DB::table('ai_providers')->where('key', 'ollama')->update(['enabled' => false]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ai_providers')) {
            DB::table('ai_providers')->where('key', 'ollama')->update(['enabled' => true]);
        }
    }
};
