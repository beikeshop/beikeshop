<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        return; // 跳过

        // Enable pgvector extension if using PostgreSQL
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            try {
                DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
            } catch (\Exception $e) {
                // Log warning if pgvector extension is not available
                logger()->warning('pgvector extension is not available. Vector memory features will be disabled.', [
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            // Note: We don't drop the extension as it might be used by other applications
            // DB::statement('DROP EXTENSION IF EXISTS vector');
        }
    }
};
