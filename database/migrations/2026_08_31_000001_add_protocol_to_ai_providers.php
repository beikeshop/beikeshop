<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('ai_providers') && ! Schema::hasColumn('ai_providers', 'protocol')) {
            Schema::table('ai_providers', fn (Blueprint $table) => $table->string('protocol', 80)->default('openai_chat_completions')->after('driver'));
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ai_providers') && Schema::hasColumn('ai_providers', 'protocol')) {
            Schema::table('ai_providers', fn (Blueprint $table) => $table->dropColumn('protocol'));
        }
    }
};
