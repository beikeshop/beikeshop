<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        return; // 跳过

        if (config('database.default') === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
        }

        Schema::table('ai_memories', function ($table) {
            if (! Schema::hasColumn('ai_memories', 'embedding')) {
                $table->json('embedding')->nullable()->after('content');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ai_memories', function ($table) {
            if (Schema::hasColumn('ai_memories', 'embedding')) {
                $table->dropColumn('embedding');
            }
        });
    }
};
