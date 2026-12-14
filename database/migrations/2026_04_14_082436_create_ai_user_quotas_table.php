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
        if (! Schema::hasTable('ai_user_quotas')) {
            Schema::create('ai_user_quotas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('type', 50);
                $table->string('resource', 50)->default('default');
                $table->integer('limit')->default(1000);
                $table->timestamps();

                $table->unique(['user_id', 'type', 'resource'], 'uk_user_type_resource');
                $table->index(['type', 'resource'], 'idx_type_resource');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_user_quotas');
    }
};
