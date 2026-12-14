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
        if (! Schema::hasTable('ai_metrics')) {
            Schema::create('ai_metrics', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255)->index();
                $table->string('type', 50);
                $table->float('value');
                $table->json('tags')->nullable();
                $table->timestamp('timestamp')->index();

                $table->index(['name', 'timestamp']);
                $table->index(['name', 'type']);
            });
        }

        if (! Schema::hasTable('ai_metric_aggregations')) {
            Schema::create('ai_metric_aggregations', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255)->index();
                $table->string('type', 50);
                $table->string('aggregation', 50);
                $table->float('value');
                $table->json('tags')->nullable();
                $table->string('period', 50);
                $table->timestamp('period_start')->nullable();
                $table->timestamp('period_end')->nullable();
                $table->timestamps();

                $table->index(['name', 'period', 'period_start']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_metric_aggregations');
        Schema::dropIfExists('ai_metrics');
    }
};
