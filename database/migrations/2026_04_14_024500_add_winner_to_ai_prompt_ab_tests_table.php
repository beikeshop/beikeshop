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
        if (! Schema::hasColumn('ai_prompt_ab_tests', 'winner')) {
            Schema::table('ai_prompt_ab_tests', function (Blueprint $table) {
                $table->string('winner', 10)->nullable()->after('status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('ai_prompt_ab_tests', 'winner')) {
            Schema::table('ai_prompt_ab_tests', function (Blueprint $table) {
                $table->dropColumn('winner');
            });
        }
    }
};
