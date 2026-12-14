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
        if (! Schema::hasTable('ai_traces')) {
            Schema::create('ai_traces', function (Blueprint $table) {
                $table->id();
                $table->uuid('trace_id')->index();
                $table->uuid('span_id');
                $table->uuid('parent_span_id')->nullable();
                $table->string('operation', 255);
                $table->json('attributes')->nullable();
                $table->json('events')->nullable();
                $table->float('start_time');
                $table->float('end_time')->nullable();
                $table->float('duration_ms')->nullable();
                $table->string('status', 50)->default('ok');
                $table->text('status_message')->nullable();
                $table->timestamp('created_at');

                $table->index(['trace_id', 'span_id']);
                $table->index(['trace_id', 'parent_span_id']);
                $table->index(['operation', 'created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_traces');
    }
};
