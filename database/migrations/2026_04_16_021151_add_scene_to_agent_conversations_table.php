<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('agent_conversations', 'scene')) {
            Schema::table('agent_conversations', function (Blueprint $table) {
                $table->string('scene', 50)->nullable()->after('title');
                $table->index('scene');
            });

            DB::table('agent_conversations')->chunkById(100, function ($conversations) {
                $sceneMap = [
                    'AdminAssistant'       => 'admin',
                    'SupervisorAgent'      => 'admin',
                    'OrderAnalysisAgent'   => 'order-analysis',
                    'CustomerInsightAgent' => 'customer-insight',
                    'ProductCatalogAgent'  => 'product-catalog',
                    'MarketingAgent'       => 'marketing',
                ];

                foreach ($conversations as $conversation) {
                    $firstAgent = DB::table('agent_conversation_messages')
                        ->where('conversation_id', $conversation->id)
                        ->orderBy('created_at', 'asc')
                        ->value('agent');

                    if ($firstAgent) {
                        $agentClass = class_basename($firstAgent);
                        $scene      = $sceneMap[$agentClass] ?? null;
                        if ($scene) {
                            DB::table('agent_conversations')
                                ->where('id', $conversation->id)
                                ->update(['scene' => $scene]);
                        }
                    }
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('agent_conversations', 'scene')) {
            Schema::table('agent_conversations', function (Blueprint $table) {
                $table->dropIndex(['scene']);
                $table->dropColumn('scene');
            });
        }
    }
};
