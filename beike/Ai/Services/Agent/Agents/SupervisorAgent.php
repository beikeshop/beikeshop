<?php

namespace Beike\Ai\Services\Agent\Agents;

use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\Logging\StructuredAiLogger;
use Beike\Ai\Services\Workflow\AgentOrchestrator;
use Beike\Ai\Services\Workflow\WorkflowDefinition;
use Beike\Ai\Services\Workflow\WorkflowResult;
use Stringable;

/**
 * 主管 Agent
 * 负责协调和监控工作 Agent
 */
class SupervisorAgent extends BaseAgent
{
    /**
     * Agent 编排器
     */
    protected AgentOrchestrator $orchestrator;

    /**
     * AI 扩展服务
     */
    protected AiExtensionService $extensionService;

    /**
     * 日志记录器
     */
    protected StructuredAiLogger $logger;

    /**
     * 主管 Agent ID
     */
    protected string $supervisorId;

    /**
     * 工作 Agent 列表
     */
    protected array $workerAgents = [];

    /**
     * Agent 能力映射
     */
    protected array $agentCapabilities = [];

    /**
     * 提示词文件路径
     */
    protected ?string $promptFile = null;

    public function __construct(
        ?string $supervisorId = null,
        ?AgentOrchestrator $orchestrator = null,
        ?AiExtensionService $extensionService = null,
        ?StructuredAiLogger $logger = null
    ) {
        $this->supervisorId     = $supervisorId     ?? 'supervisor_default';
        $this->orchestrator     = $orchestrator     ?? app(AgentOrchestrator::class);
        $this->extensionService = $extensionService ?? app(AiExtensionService::class);
        $this->logger           = $logger           ?? new StructuredAiLogger;
    }

    /**
     * Agent 描述（实现 BaseAgent 抽象方法）
     */
    public function description(): string
    {
        return '主管 Agent，负责协调和监控工作 Agent，管理复杂工作流执行与多 Agent 任务分配。';
    }

    /**
     * 获取场景标识（实现 BaseAgent 抽象方法）
     */
    public function getScene(): string
    {
        return 'supervisor';
    }

    /**
     * 系统提示词/指令
     */
    public function instructions(): Stringable|string
    {
        $file = $this->getPromptFilePath();

        if ($file) {
            return $this->loadPromptFromMarkdown($file);
        }

        return '你是 BeikeShop 电商管理系统的主管 Agent，负责协调各个工作 Agent 完成复杂任务。你不直接处理具体业务，而是根据任务需求分配合适的工作 Agent，并监控执行结果。';
    }

    /**
     * 获取核心工具列表
     * Supervisor 不直接调用业务工具，由 Orchestrator 协调
     */
    protected function getCoreTools(): array
    {
        return [];
    }

    /**
     * 注册工作 Agent
     */
    public function registerWorker(string $agentId, array $capabilities = []): self
    {
        $this->workerAgents[]              = $agentId;
        $this->agentCapabilities[$agentId] = $capabilities;

        $this->logger->logInfo('Worker agent registered', [
            'supervisor_id' => $this->supervisorId,
            'worker_id'     => $agentId,
            'capabilities'  => $capabilities,
        ]);

        return $this;
    }

    /**
     * 分配任务给合适的工作 Agent
     */
    public function assignTask(string $task, array $requiredCapabilities = []): array
    {
        $this->logger->logInfo('Assigning task', [
            'supervisor_id'         => $this->supervisorId,
            'task'                  => $task,
            'required_capabilities' => $requiredCapabilities,
        ]);

        // 找到匹配能力的工作 Agent
        $matchedAgents = $this->findMatchingAgents($requiredCapabilities);

        if (empty($matchedAgents)) {
            $this->logger->logWarning('No matching agent found', [
                'required_capabilities' => $requiredCapabilities,
            ]);

            return [
                'success' => false,
                'error'   => 'No agent with required capabilities found',
            ];
        }

        // 选择第一个匹配的 Agent
        $selectedAgent = $matchedAgents[0];

        try {
            $agent  = $this->extensionService->agent($selectedAgent);
            $result = $agent->prompt($task);

            $this->logger->logInfo('Task assigned and completed', [
                'agent_id' => $selectedAgent,
                'success'  => true,
            ]);

            return [
                'success'  => true,
                'agent_id' => $selectedAgent,
                'result'   => $result,
            ];
        } catch (\Throwable $e) {
            $this->logger->logError('Task assignment failed', $e);

            return [
                'success'  => false,
                'agent_id' => $selectedAgent,
                'error'    => $e->getMessage(),
            ];
        }
    }

    /**
     * 协调多个工作 Agent 完成复杂任务
     */
    public function coordinateTask(string $task, array $agentIds = []): array
    {
        $agents = empty($agentIds) ? $this->workerAgents : $agentIds;

        $this->logger->logInfo('Coordinating task across agents', [
            'supervisor_id' => $this->supervisorId,
            'agents'        => $agents,
        ]);

        return $this->orchestrator->coordinate($agents, $task);
    }

    /**
     * 执行工作流
     */
    public function executeWorkflow(WorkflowDefinition $workflow, string $input): WorkflowResult
    {
        $this->logger->logInfo('Supervisor executing workflow', [
            'supervisor_id' => $this->supervisorId,
            'workflow_id'   => $workflow->getId(),
        ]);

        return $this->orchestrator->executeWorkflow($workflow, $input);
    }

    /**
     * 汇总工作 Agent 的结果
     */
    public function aggregateResults(array $results): string
    {
        $summary = "任务执行汇总:\n\n";

        foreach ($results as $agentId => $result) {
            $summary .= "Agent: {$agentId}\n";
            $summary .= '结果: ' . (is_string($result) ? $result : json_encode($result)) . "\n\n";
        }

        return $summary;
    }

    /**
     * 查找匹配能力的工作 Agent
     */
    protected function findMatchingAgents(array $requiredCapabilities): array
    {
        if (empty($requiredCapabilities)) {
            return $this->workerAgents;
        }

        $matched = [];
        foreach ($this->agentCapabilities as $agentId => $capabilities) {
            if (empty(array_diff($requiredCapabilities, $capabilities))) {
                $matched[] = $agentId;
            }
        }

        return $matched;
    }

    /**
     * 获取所有工作 Agent
     */
    public function getWorkers(): array
    {
        return $this->workerAgents;
    }

    /**
     * 获取 Agent 能力
     */
    public function getAgentCapabilities(string $agentId): array
    {
        return $this->agentCapabilities[$agentId] ?? [];
    }
}
