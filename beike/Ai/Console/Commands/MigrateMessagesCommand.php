<?php

namespace Beike\Ai\Console\Commands;

use App\AgentConversationMessage;
use Beike\Ai\Services\Rendering\LegacyMessageAdapter;
use Illuminate\Console\Command;

class MigrateMessagesCommand extends Command
{
    protected $signature = 'ai:migrate-messages {--batch=100} {--dry-run}';

    protected $description = '迁移旧格式消息到新格式';

    private LegacyMessageAdapter $adapter;

    public function __construct()
    {
        parent::__construct();
        $this->adapter = new LegacyMessageAdapter;
    }

    public function handle(): int
    {
        $batchSize = (int) $this->option('batch');
        $dryRun    = (bool) $this->option('dry-run');

        $total = AgentConversationMessage::count();
        $this->info("开始迁移 {$total} 条消息...");

        if ($dryRun) {
            $this->warn('运行于 dry-run 模式');
        }

        $migrated = 0;
        $skipped  = 0;

        AgentConversationMessage::chunk($batchSize, function ($messages) use ($dryRun, &$migrated, &$skipped) {
            foreach ($messages as $msg) {
                if ($this->needsMigration($msg)) {
                    $this->migrateMessage($msg, $dryRun);
                    $migrated++;
                } else {
                    $skipped++;
                }
            }
            $this->info("已处理 {$migrated} 条迁移, {$skipped} 条跳过...");
        });

        $this->info("迁移完成，共迁移 {$migrated} 条，跳过 {$skipped} 条");

        return Command::SUCCESS;
    }

    private function needsMigration(AgentConversationMessage $msg): bool
    {
        $content = json_decode($msg->content, true);
        if (! is_array($content)) {
            return false;
        }

        return isset($content['tool_meta']) || isset($content['blocks']) ||
               (isset($content['type']) && isset($content['content']) && ! isset($content['data']));
    }

    private function migrateMessage(AgentConversationMessage $msg, bool $dryRun): void
    {
        $oldContent = json_decode($msg->content, true);
        $newMessage = $this->adapter->adapt($oldContent);
        $newContent = $newMessage->toArray();

        if ($dryRun) {
            $this->line("  [DRY-RUN] 迁移消息 #{$msg->id}");
        } else {
            $msg->content = json_encode($newContent, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $msg->save();
        }
    }
}
