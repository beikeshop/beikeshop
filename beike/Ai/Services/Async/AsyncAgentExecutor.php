<?php

namespace Beike\Ai\Services\Async;

use Beike\Ai\Services\AiExtensionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * 异步 Agent 执行器
 * 支持基于队列的异步执行
 */
class AsyncAgentExecutor
{
    /**
     * AI 扩展服务
     */
    protected AiExtensionService $extensionService;

    /**
     * 任务 TTL（秒）
     */
    protected int $jobTtl = 86400;

    public function __construct(AiExtensionService $extensionService)
    {
        $this->extensionService = $extensionService;
    }

    /**
     * 分发异步任务
     */
    public function dispatch(
        string $scene,
        string $message,
        array $context = []
    ): JobId {
        $jobId = new JobId(Str::uuid()->toString());

        // 存储任务信息
        $this->storeJob($jobId, [
            'scene'      => $scene,
            'message'    => $message,
            'context'    => $context,
            'status'     => JobStatus::PENDING,
            'created_at' => now()->toIso8601String(),
        ]);

        // 分发到队列
        $this->dispatchToQueue($jobId, $scene, $message, $context);

        return $jobId;
    }

    /**
     * 获取任务状态
     */
    public function getStatus(JobId $jobId): JobStatus
    {
        $job = $this->getJob($jobId);

        if ($job === null) {
            return new JobStatus(JobStatus::FAILED, 'Job not found');
        }

        return new JobStatus(
            $job['status']   ?? JobStatus::PENDING,
            $job['message']  ?? null,
            $job['progress'] ?? 0,
            $job['metadata'] ?? []
        );
    }

    /**
     * 获取任务结果
     */
    public function getResult(JobId $jobId): ?array
    {
        $job = $this->getJob($jobId);

        if ($job === null || $job['status'] !== JobStatus::COMPLETED) {
            return null;
        }

        return $job['result'] ?? null;
    }

    /**
     * 取消任务
     */
    public function cancel(JobId $jobId): bool
    {
        $job = $this->getJob($jobId);

        if ($job === null) {
            return false;
        }

        if ($job['status'] === JobStatus::COMPLETED || $job['status'] === JobStatus::FAILED) {
            return false;
        }

        $job['status']       = JobStatus::CANCELLED;
        $job['cancelled_at'] = now()->toIso8601String();

        $this->storeJob($jobId, $job);

        return true;
    }

    /**
     * 等待任务完成
     */
    public function wait(JobId $jobId, int $timeout = 60, int $interval = 1): ?array
    {
        $startTime = time();

        while (time() - $startTime < $timeout) {
            $status = $this->getStatus($jobId);

            if ($status->isCompleted()) {
                return $this->getResult($jobId);
            }

            if ($status->isFailed() || $status->isCancelled()) {
                return null;
            }

            sleep($interval);
        }

        return null;
    }

    /**
     * 批量执行
     */
    public function dispatchBatch(array $requests): array
    {
        $jobIds = [];

        foreach ($requests as $request) {
            $jobIds[] = $this->dispatch(
                $request['scene'],
                $request['message'],
                $request['context'] ?? []
            );
        }

        return $jobIds;
    }

    /**
     * 获取批量结果
     */
    public function getBatchResults(array $jobIds): array
    {
        $results = [];

        foreach ($jobIds as $jobId) {
            $results[(string) $jobId] = [
                'status' => $this->getStatus($jobId)->toArray(),
                'result' => $this->getResult($jobId),
            ];
        }

        return $results;
    }

    /**
     * 分发到队列
     */
    protected function dispatchToQueue(
        JobId $jobId,
        string $scene,
        string $message,
        array $context
    ): void {
        // 使用 Laravel 队列系统
        // 这里简化实现，实际应该创建 Job 类
        dispatch(function () use ($jobId, $scene, $message, $context) {
            $this->executeJob($jobId, $scene, $message, $context);
        });
    }

    /**
     * 执行任务
     */
    protected function executeJob(
        JobId $jobId,
        string $scene,
        string $message,
        array $context
    ): void {
        // 更新状态为运行中
        $this->updateJobStatus($jobId, JobStatus::RUNNING, 'Executing agent');

        try {
            // 执行 Agent
            $agent  = $this->extensionService->agent($scene);
            $result = $agent->prompt($message);

            // 存储结果
            $job           = $this->getJob($jobId);
            $job['status'] = JobStatus::COMPLETED;
            $job['result'] = [
                'response'     => (string) $result,
                'completed_at' => now()->toIso8601String(),
            ];
            $this->storeJob($jobId, $job);
        } catch (\Throwable $e) {
            // 存储错误
            $job           = $this->getJob($jobId);
            $job['status'] = JobStatus::FAILED;
            $job['error']  = [
                'message'   => $e->getMessage(),
                'exception' => get_class($e),
                'failed_at' => now()->toIso8601String(),
            ];
            $this->storeJob($jobId, $job);
        }
    }

    /**
     * 存储任务
     */
    protected function storeJob(JobId $jobId, array $data): void
    {
        Cache::put("ai.job.{$jobId}", $data, $this->jobTtl);
    }

    /**
     * 获取任务
     */
    protected function getJob(JobId $jobId): ?array
    {
        return Cache::get("ai.job.{$jobId}");
    }

    /**
     * 更新任务状态
     */
    protected function updateJobStatus(JobId $jobId, string $status, ?string $message = null): void
    {
        $job = $this->getJob($jobId);
        if ($job !== null) {
            $job['status'] = $status;
            if ($message !== null) {
                $job['message'] = $message;
            }
            $this->storeJob($jobId, $job);
        }
    }

    /**
     * 设置任务 TTL
     */
    public function setJobTtl(int $ttl): self
    {
        $this->jobTtl = $ttl;

        return $this;
    }
}
