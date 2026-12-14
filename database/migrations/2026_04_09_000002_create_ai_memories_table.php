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
        return; // 跳过

        $driver = DB::connection()->getDriverName();

        Schema::create('ai_memories', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 100)->index();
            $table->string('key', 255)->index();
            $table->json('content');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['session_id', 'key']);
            $table->index('created_at');
        });

        // Add vector column for PostgreSQL with pgvector
        if ($driver === 'pgsql') {
            try {
                DB::statement('ALTER TABLE ai_memories ADD COLUMN embedding vector(1536)');
                // Create vector index for similarity search
                DB::statement('CREATE INDEX ai_memories_embedding_idx ON ai_memories USING ivfflat (embedding vector_cosine_ops) WITH (lists = 100)');
            } catch (\Exception $e) {
                logger()->warning('Failed to add vector column to ai_memories table', [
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
            try {
                DB::statement('DROP INDEX IF EXISTS ai_memories_embedding_idx');
                DB::statement('ALTER TABLE ai_memories DROP COLUMN IF EXISTS embedding');
            } catch (\Exception $e) {
                // Ignore errors during rollback
            }
        }

        Schema::dropIfExists('ai_memories');
    }
};
