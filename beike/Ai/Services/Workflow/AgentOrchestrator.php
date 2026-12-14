<?php

namespace Beike\Ai\Services\Workflow;

use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\AiProviderService;
use Beike\Ai\Services\Logging\StructuredAiLogger;
use Beike\Ai\Services\Memory\SharedMemory;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Agent 编排器
 * 协调多个 Agent 完成复杂工作流
 */
class AgentOrchestrator
{
    /**
     * AI 扩展服务
     */
    protected AiExtensionService $extensionService;

    /**
     * 日志记录器
     */
    protected StructuredAiLogger $logger;

    /**
     * 步骤结果缓存
     */
    protected array $stepResults = [];

    /**
     * 执行上下文
     */
    protected array $context = [];

    /**
     * 共享内存
     */
    protected SharedMemory $sharedMemory;

    public function __construct(
        AiExtensionService $extensionService,
        ?StructuredAiLogger $logger = null
    ) {
        $this->extensionService = $extensionService;
        $this->logger           = $logger ?? new StructuredAiLogger;
    }

    /**
     * 执行工作流
     */
    public function executeWorkflow(
        WorkflowDefinition $workflow,
        string $initialInput,
        array $context = []
    ): WorkflowResult {
        $startTime                      = microtime(true);
        $this->context                  = $context;
        $this->stepResults              = [];
        $this->sharedMemory             = new SharedMemory($workflow->getId());
        $this->context['shared_memory'] = $this->sharedMemory;

        $this->logger->startTrace([
            'workflow_id'   => $workflow->getId(),
            'workflow_name' => $workflow->getName(),
        ]);

        // 验证工作流
        $errors = $workflow->validate();
        if (! empty($errors)) {
            $this->logger->logError('Workflow validation failed', new RuntimeException(implode(', ', $errors)));

            return new WorkflowResult(
                $workflow->getId(),
                false,
                [],
                $errors,
                0
            );
        }

        // 获取执行顺序
        $executionOrder = $workflow->getExecutionOrder();

        $this->logger->logInfo('Starting workflow execution', [
            'execution_order' => $executionOrder,
        ]);

        $stepErrors = [];

        try {
            // 按顺序执行步骤
            foreach ($executionOrder as $stepId) {
                $step = $workflow->getStep($stepId);

                // 检查条件
                if ($step->condition && ! $this->evaluateCondition($step->condition, $stepId)) {
                    $this->logger->logInfo('Step skipped due to condition', ['step_id' => $stepId]);

                    continue;
                }

                // 检查依赖是否成功
                if (! $this->checkDependencies($step->dependencies, $stepErrors)) {
                    $this->logger->logWarning('Step skipped due to failed dependencies', [
                        'step_id'      => $stepId,
                        'dependencies' => $step->dependencies,
                    ]);

                    if ($workflow->getFailureStrategy() === 'stop') {
                        break;
                    }

                    continue;
                }

                // 执行步骤
                try {
                    // 检查是否需要人工审批
                    if ($step->approvalRequired) {
                        $approvalStatus = $this->checkApproval($workflow->getId(), $stepId);
                        if ($approvalStatus === 'pending') {
                            $duration = (microtime(true) - $startTime) * 1000;

                            return new WorkflowResult(
                                $workflow->getId(),
                                false,
                                $this->stepResults,
                                [],
                                round($duration, 2),
                                [
                                    'status'      => 'awaiting_approval',
                                    'step_id'     => $stepId,
                                    'message'     => $step->approvalMessage,
                                    'workflow_id' => $workflow->getId(),
                                ]
                            );
                        }
                        if ($approvalStatus === 'rejected') {
                            $stepErrors[$stepId] = [
                                'message'   => 'Action rejected by user',
                                'exception' => 'ApprovalRejected',
                            ];

                            $this->logger->logWarning("Step '{$stepId}' rejected by user");

                            if ($workflow->getFailureStrategy() === 'stop') {
                                break;
                            }

                            continue;
                        }
                    }

                    $stepResult                 = $this->executeStep($step, $initialInput, $workflow);
                    $this->stepResults[$stepId] = $stepResult['result'];

                    if (! $stepResult['success']) {
                        throw new RuntimeException($stepResult['error'] ?? 'Unknown error');
                    }

                    $this->logger->logInfo('Step completed', [
                        'step_id'  => $stepId,
                        'success'  => true,
                        'attempts' => $stepResult['attempts'],
                    ]);
                } catch (\Throwable $e) {
                    $stepErrors[$stepId] = [
                        'message'   => $e->getMessage(),
                        'exception' => get_class($e),
                    ];

                    $this->logger->logError("Step '{$stepId}' failed", $e);

                    if ($workflow->getFailureStrategy() === 'stop') {
                        break;
                    }
                }
            }
        } catch (\Throwable $e) {
            $this->logger->logError('Workflow execution failed', $e);
            $stepErrors['workflow'] = [
                'message'   => $e->getMessage(),
                'exception' => get_class($e),
            ];
        }

        $duration = (microtime(true) - $startTime) * 1000;

        $result = new WorkflowResult(
            $workflow->getId(),
            empty($stepErrors),
            $this->stepResults,
            $stepErrors,
            round($duration, 2),
            $this->context
        );

        $this->logger->endTrace($result->toArray());

        return $result;
    }

    /**
     * 执行单个步骤
     */
    protected function executeStep(
        WorkflowStep $step,
        string $initialInput,
        WorkflowDefinition $workflow
    ): array {
        $startTime = microtime(true);

        // 获取 Agent
        $agent = $this->extensionService->agent($step->agentId);

        // 准备输入
        $input = $this->prepareInput($step, $initialInput);

        // 应用转换器
        if ($step->transformer) {
            $input = ($step->transformer)($input, $this->stepResults, $this->context);
        }

        $retryCount      = $step->retryCount;
        $retryDelay      = $step->retryDelay;
        $maxAttempts     = $retryCount + 1;
        $attempts        = 0;
        $lastError       = null;
        $result          = null;
        $primaryProvider = config('ai.default', 'openai');

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $attempts++;

            try {
                $providerService = app(AiProviderService::class);

                $result = $providerService->executeWithFallback(
                    function () use ($agent, $input) {
                        return $agent->prompt($input);
                    },
                    $primaryProvider
                );

                // AiProviderService returns error array on failure
                if (is_array($result) && ($result['error'] ?? false)) {
                    throw new RuntimeException($result['message'] ?? 'AI provider error');
                }

                $lastError = null;

                break;
            } catch (\Throwable $e) {
                $lastError = $e;

                $this->logger->logWarning("Step '{$step->agentId}' attempt {$attempt}/{$maxAttempts} failed", [
                    'error'   => $e->getMessage(),
                    'attempt' => $attempt,
                    'max'     => $maxAttempts,
                ]);

                if ($attempt < $maxAttempts) {
                    usleep($retryDelay * 1000);
                }
            }
        }

        $duration = (microtime(true) - $startTime) * 1000;

        $success = $lastError === null;

        $this->logger->logToolCall(
            $step->agentId,
            ['input' => $input],
            $result,
            $duration,
            $success
        );

        return [
            'result'   => $result,
            'success'  => $success,
            'attempts' => $attempts,
            'error'    => $lastError?->getMessage(),
            'duration' => round($duration, 2),
        ];
    }

    /**
     * 准备步骤输入
     */
    protected function prepareInput(WorkflowStep $step, string $initialInput): string
    {
        $parts = [$initialInput];

        // 添加共享内存数据
        $sharedData = $this->sharedMemory->all();
        if (! empty($sharedData)) {
            $memoryStr = "\n\n共享记忆:\n";
            foreach ($sharedData as $key => $value) {
                $memoryStr .= "- {$key}: " . (is_string($value) ? $value : json_encode($value)) . "\n";
            }
            $parts[] = $memoryStr;
        }

        if (empty($step->dependencies)) {
            return implode('', $parts);
        }

        // 合并依赖步骤的结果
        $dependencyResults = [];
        foreach ($step->dependencies as $depId) {
            if (isset($this->stepResults[$depId])) {
                $dependencyResults[$depId] = $this->stepResults[$depId];
            }
        }

        if (empty($dependencyResults)) {
            return implode('', $parts);
        }

        // 将依赖结果作为上下文添加到输入
        $contextStr = "\n\n前置步骤结果:\n";
        foreach ($dependencyResults as $depId => $result) {
            $contextStr .= "- {$depId}: " . (is_string($result) ? $result : json_encode($result)) . "\n";
        }

        $parts[] = $contextStr;

        return implode('', $parts);
    }

    /**
     * 评估条件
     */
    protected function evaluateCondition(callable $condition, string $stepId): bool
    {
        try {
            return (bool) $condition($this->stepResults, $this->context);
        } catch (\Throwable $e) {
            $this->logger->logWarning('Condition evaluation failed', [
                'step_id' => $stepId,
                'error'   => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * 检查依赖是否成功
     */
    protected function checkDependencies(array $dependencies, array $errors): bool
    {
        foreach ($dependencies as $depId) {
            if (isset($errors[$depId])) {
                return false;
            }
        }

        return true;
    }

    /**
     * 委托任务给另一个 Agent
     */
    public function delegate(
        string $fromAgent,
        string $toAgent,
        string $task,
        array $context = []
    ): DelegationResult {
        $startTime    = microtime(true);
        $delegationId = uniqid('del_', true);

        $this->logger->logInfo('Delegating task', [
            'delegation_id' => $delegationId,
            'from_agent'    => $fromAgent,
            'to_agent'      => $toAgent,
            'task'          => $task,
        ]);

        $enhancedInput = "[Delegated from '{$fromAgent}']\nContext: " . json_encode($context, JSON_UNESCAPED_UNICODE) . "\n\nTask: {$task}";

        try {
            $agent    = $this->extensionService->agent($toAgent);
            $result   = $agent->prompt($enhancedInput);
            $duration = (microtime(true) - $startTime) * 1000;

            return new DelegationResult(
                $delegationId,
                $fromAgent,
                $toAgent,
                $task,
                $result,
                true,
                null,
                round($duration, 2),
                $context
            );
        } catch (\Throwable $e) {
            $duration = (microtime(true) - $startTime) * 1000;

            $this->logger->logError('Delegation failed', $e);

            return new DelegationResult(
                $delegationId,
                $fromAgent,
                $toAgent,
                $task,
                null,
                false,
                $e->getMessage(),
                round($duration, 2),
                $context
            );
        }
    }

    /**
     * 协调多个 Agent 完成任务
     * 支持顺序执行（默认）和队列并行执行
     */
    public function coordinate(
        array $agents,
        string $task,
        array $context = [],
        array $options = []
    ): array {
        $useQueue = $options['use_queue'] ?? false;

        $this->logger->logInfo('Coordinating agents', [
            'agents'    => $agents,
            'task'      => $task,
            'use_queue' => $useQueue,
        ]);

        if ($useQueue) {
            return $this->coordinateParallel($agents, $task);
        }

        return $this->coordinateSequential($agents, $task);
    }

    /**
     * 顺序执行多个 Agent（默认，向后兼容）
     */
    protected function coordinateSequential(array $agents, string $task): array
    {
        $results = [];
        $errors  = [];

        foreach ($agents as $agentId) {
            try {
                $agent             = $this->extensionService->agent($agentId);
                $results[$agentId] = $agent->prompt($task);

                $this->logger->logInfo('Agent completed', [
                    'agent_id' => $agentId,
                    'success'  => true,
                ]);
            } catch (\Throwable $e) {
                $errors[$agentId] = [
                    'message'   => $e->getMessage(),
                    'exception' => get_class($e),
                ];

                $this->logger->logError("Agent '{$agentId}' failed", $e);
            }
        }

        return [
            'results' => $results,
            'errors'  => $errors,
            'success' => empty($errors),
        ];
    }

    /**
     * 队列并行执行多个 Agent
     */
    protected function coordinateParallel(array $agents, string $task): array
    {
        $batchId = uniqid('batch_', true);
        $results = [];
        $errors  = [];

        foreach ($agents as $agentId) {
            $cacheKey = "agent_parallel.{$batchId}.{$agentId}";
            AgentTaskPromise::dispatch($batchId, $agentId, $task, $cacheKey)
                ->onQueue('ai-tasks');
        }

        $maxWait         = 60_000_000;
        $waited          = 0;
        $pollInterval    = 50_000;
        $maxPollInterval = 500_000;

        while ($waited < $maxWait) {
            $allDone = true;
            foreach ($agents as $agentId) {
                $cacheKey = "agent_parallel.{$batchId}.{$agentId}";
                if (! Cache::has($cacheKey)) {
                    $allDone = false;

                    break;
                }
            }
            if ($allDone) {
                break;
            }
            usleep($pollInterval);
            $waited += $pollInterval;
            $pollInterval = min($pollInterval * 2, $maxPollInterval);
        }

        foreach ($agents as $agentId) {
            $cacheKey = "agent_parallel.{$batchId}.{$agentId}";
            $cached   = Cache::get($cacheKey);

            if ($cached === null) {
                $errors[$agentId] = [
                    'message'   => 'Task did not complete within timeout',
                    'exception' => 'TimeoutException',
                ];
            } elseif (isset($cached['error'])) {
                $errors[$agentId] = [
                    'message'   => $cached['error'],
                    'exception' => $cached['exception'] ?? 'AgentException',
                ];
            } else {
                $results[$agentId] = $cached['result'];

                $this->logger->logInfo('Agent completed', [
                    'agent_id' => $agentId,
                    'success'  => true,
                    'mode'     => 'parallel',
                ]);
            }
        }

        foreach ($agents as $agentId) {
            Cache::forget("agent_parallel.{$batchId}.{$agentId}");
        }

        return [
            'results' => $results,
            'errors'  => $errors,
            'success' => empty($errors),
        ];
    }

    /**
     * 检查工作流步骤的审批状态
     */
    protected function checkApproval(string $workflowId, string $stepId): string
    {
        $cacheKey = "workflow_approval.{$workflowId}.{$stepId}";
        $status   = Cache::get($cacheKey, 'pending');

        return in_array($status, ['approved', 'rejected']) ? $status : 'pending';
    }

    /**
     * 审批或拒绝工作流步骤
     */
    public function approveStep(string $workflowId, string $stepId, bool $approved = true): bool
    {
        $cacheKey = "workflow_approval.{$workflowId}.{$stepId}";

        return Cache::put($cacheKey, $approved ? 'approved' : 'rejected', 3600);
    }

    /**
     * 创建工作流构建器
     */
    public static function createWorkflow(string $id, string $name): WorkflowDefinition
    {
        return new WorkflowDefinition($id, $name);
    }
}
