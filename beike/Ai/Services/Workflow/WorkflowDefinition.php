<?php

namespace Beike\Ai\Services\Workflow;

use Closure;
use InvalidArgumentException;

/**
 * 工作流定义
 * 支持多 Agent 协作的复杂工作流
 */
class WorkflowDefinition
{
    /**
     * 工作流 ID
     */
    protected string $id;

    /**
     * 工作流名称
     */
    protected string $name;

    /**
     * 工作流描述
     */
    protected string $description = '';

    /**
     * 工作流步骤
     */
    protected array $steps = [];

    /**
     * 步骤依赖关系
     */
    protected array $dependencies = [];

    /**
     * 全局超时（秒）
     */
    protected int $timeout = 300;

    /**
     * 失败策略
     */
    protected string $failureStrategy = 'stop'; // 'stop', 'continue', 'rollback'

    /**
     * 重试配置
     */
    protected array $retryConfig = [
        'enabled'      => true,
        'max_attempts' => 2,
        'delay_ms'     => 1000,
    ];

    public function __construct(string $id, string $name)
    {
        $this->id   = $id;
        $this->name = $name;
    }

    /**
     * 设置描述
     */
    public function description(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    /**
     * 添加步骤
     */
    public function addStep(
        string $stepId,
        string $agentId,
        array $dependsOn = [],
        ?Closure $condition = null,
        ?Closure $transformer = null
    ): self {
        if (isset($this->steps[$stepId])) {
            throw new InvalidArgumentException("Step '{$stepId}' already exists");
        }

        $this->steps[$stepId] = new WorkflowStep(
            $stepId,
            $agentId,
            $dependsOn,
            $condition,
            $transformer
        );

        $this->dependencies[$stepId] = $dependsOn;

        return $this;
    }

    /**
     * 设置步骤超时
     */
    public function setStepTimeout(string $stepId, int $timeout): self
    {
        if (! isset($this->steps[$stepId])) {
            throw new InvalidArgumentException("Step '{$stepId}' does not exist");
        }

        $this->steps[$stepId]->timeout = $timeout;

        return $this;
    }

    /**
     * 设置全局超时
     */
    public function setTimeout(int $timeout): self
    {
        $this->timeout = $timeout;

        return $this;
    }

    /**
     * 设置失败策略
     */
    public function onFailure(string $strategy): self
    {
        if (! in_array($strategy, ['stop', 'continue', 'rollback'])) {
            throw new InvalidArgumentException("Invalid failure strategy: {$strategy}");
        }

        $this->failureStrategy = $strategy;

        return $this;
    }

    /**
     * 设置重试配置
     */
    public function withRetry(int $maxAttempts = 2, int $delayMs = 1000): self
    {
        $this->retryConfig = [
            'enabled'      => true,
            'max_attempts' => $maxAttempts,
            'delay_ms'     => $delayMs,
        ];

        return $this;
    }

    /**
     * 禁用重试
     */
    public function withoutRetry(): self
    {
        $this->retryConfig['enabled'] = false;

        return $this;
    }

    /**
     * 设置步骤需要人工审批
     */
    public function requireApproval(string $stepId, string $message = 'Please approve this action'): self
    {
        $step = $this->getStep($stepId);
        if ($step) {
            $step->approvalRequired = true;
            $step->approvalMessage  = $message;
        }

        return $this;
    }

    /**
     * 获取执行顺序（拓扑排序）
     */
    public function getExecutionOrder(): array
    {
        $visited  = [];
        $order    = [];
        $visiting = [];

        foreach (array_keys($this->steps) as $stepId) {
            $this->topologicalSort($stepId, $visited, $visiting, $order);
        }

        return $order;
    }

    /**
     * 拓扑排序辅助方法
     */
    protected function topologicalSort(
        string $stepId,
        array &$visited,
        array &$visiting,
        array &$order
    ): void {
        if (isset($visited[$stepId])) {
            return;
        }

        if (isset($visiting[$stepId])) {
            throw new InvalidArgumentException("Circular dependency detected at step '{$stepId}'");
        }

        $visiting[$stepId] = true;

        foreach ($this->dependencies[$stepId] ?? [] as $dependency) {
            $this->topologicalSort($dependency, $visited, $visiting, $order);
        }

        unset($visiting[$stepId]);
        $visited[$stepId] = true;
        $order[]          = $stepId;
    }

    /**
     * 获取步骤
     */
    public function getStep(string $stepId): ?WorkflowStep
    {
        return $this->steps[$stepId] ?? null;
    }

    /**
     * 获取所有步骤
     */
    public function getSteps(): array
    {
        return $this->steps;
    }

    /**
     * 获取步骤依赖
     */
    public function getDependencies(string $stepId): array
    {
        return $this->dependencies[$stepId] ?? [];
    }

    /**
     * 验证工作流定义
     */
    public function validate(): array
    {
        $errors = [];

        // 检查是否有步骤
        if (empty($this->steps)) {
            $errors[] = 'Workflow has no steps';
        }

        // 检查依赖是否存在
        foreach ($this->dependencies as $stepId => $deps) {
            foreach ($deps as $dep) {
                if (! isset($this->steps[$dep])) {
                    $errors[] = "Step '{$stepId}' depends on non-existent step '{$dep}'";
                }
            }
        }

        // 检查循环依赖
        try {
            $this->getExecutionOrder();
        } catch (InvalidArgumentException $e) {
            $errors[] = $e->getMessage();
        }

        return $errors;
    }

    /**
     * 转换为数组
     */
    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,
            'steps'       => array_map(fn ($step) => [
                'id'                => $step->id,
                'agent_id'          => $step->agentId,
                'dependencies'      => $step->dependencies,
                'timeout'           => $step->timeout,
                'config'            => $step->config,
                'retry_count'       => $step->retryCount,
                'retry_delay'       => $step->retryDelay,
                'approval_required' => $step->approvalRequired,
                'approval_message'  => $step->approvalMessage,
            ], $this->steps),
            'timeout'          => $this->timeout,
            'failure_strategy' => $this->failureStrategy,
            'retry_config'     => $this->retryConfig,
        ];
    }

    /**
     * 从数组创建
     */
    public static function fromArray(array $data): self
    {
        $workflow = new self($data['id'], $data['name']);

        if (isset($data['description'])) {
            $workflow->description($data['description']);
        }

        if (isset($data['timeout'])) {
            $workflow->setTimeout($data['timeout']);
        }

        if (isset($data['failure_strategy'])) {
            $workflow->onFailure($data['failure_strategy']);
        }

        if (isset($data['retry_config']['enabled']) && ! $data['retry_config']['enabled']) {
            $workflow->withoutRetry();
        } elseif (isset($data['retry_config']['max_attempts'], $data['retry_config']['delay_ms'])) {
            $workflow->withRetry(
                (int) $data['retry_config']['max_attempts'],
                (int) $data['retry_config']['delay_ms']
            );
        }

        foreach ($data['steps'] ?? [] as $stepData) {
            $workflow->addStep(
                $stepData['id'],
                $stepData['agent_id'],
                $stepData['dependencies'] ?? []
            );

            if (isset($stepData['timeout'])) {
                $workflow->setStepTimeout($stepData['id'], $stepData['timeout']);
            }

            $step = $workflow->getStep($stepData['id']);
            if ($step === null) {
                continue;
            }

            $step->config           = is_array($stepData['config'] ?? null) ? $stepData['config'] : [];
            $step->retryCount       = (int) ($stepData['retry_count'] ?? $step->retryCount);
            $step->retryDelay       = (int) ($stepData['retry_delay'] ?? $step->retryDelay);
            $step->approvalRequired = (bool) ($stepData['approval_required'] ?? false);
            $step->approvalMessage  = (string) ($stepData['approval_message'] ?? '');
        }

        return $workflow;
    }

    /**
     * 获取 ID
     */
    public function getId(): string
    {
        return $this->id;
    }

    /**
     * 获取名称
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * 获取超时
     */
    public function getTimeout(): int
    {
        return $this->timeout;
    }

    /**
     * 获取失败策略
     */
    public function getFailureStrategy(): string
    {
        return $this->failureStrategy;
    }

    /**
     * 获取重试配置
     */
    public function getRetryConfig(): array
    {
        return $this->retryConfig;
    }
}
