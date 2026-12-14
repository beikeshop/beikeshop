<?php

namespace Beike\Ai\Services\Security;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

/**
 * 审计日志记录器
 */
class AuditLogger
{
    /**
     * 日志通道
     */
    protected string $channel = 'ai-audit';

    /**
     * 记录 Agent 执行
     */
    public function logAgentExecution(array $log): void
    {
        $this->log(
            'agent_execution',
            'agent',
            $log['agent_id'] ?? null,
            $log['params']   ?? [],
            $log['result']   ?? null,
            $log['status']   ?? 'success',
            $log['error']    ?? null
        );
    }

    /**
     * 记录工具访问
     */
    public function logToolAccess(int $userId, string $toolId, array $params = []): void
    {
        $this->log(
            'tool_access',
            'tool',
            $toolId,
            $params,
            null,
            'success'
        );
    }

    /**
     * 记录安全事件
     */
    public function logSecurityEvent(array $event): void
    {
        $this->log(
            $event['action']        ?? 'security_event',
            $event['resource_type'] ?? null,
            $event['resource_id']   ?? null,
            $event['params']        ?? [],
            $event['result']        ?? null,
            $event['status']        ?? 'warning',
            $event['error']         ?? null
        );
    }

    /**
     * 记录数据访问
     */
    public function logDataAccess(int $userId, string $dataType, string $dataId, string $action): void
    {
        $this->log(
            $action,
            $dataType,
            $dataId,
            ['user_id' => $userId],
            null,
            'success'
        );
    }

    /**
     * 通用日志方法
     */
    protected function log(
        string $action,
        ?string $resourceType,
        ?string $resourceId,
        array $params = [],
        $result = null,
        string $status = 'success',
        ?string $error = null
    ): void {
        try {
            DB::table('ai_audit_logs')->insert([
                'user_id'       => auth()->id(),
                'action'        => $action,
                'resource_type' => $resourceType,
                'resource_id'   => $resourceId,
                'params'        => json_encode($params),
                'result'        => json_encode($result),
                'status'        => $status,
                'error'         => $error,
                'ip_address'    => Request::ip(),
                'user_agent'    => Request::userAgent(),
                'trace_id'      => request()->attributes->get('trace_id'),
                'created_at'    => now(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Audit log write failed', [
                'error'         => $e->getMessage(),
                'action'        => $action,
                'resource_type' => $resourceType ?? null,
            ]);
        }
    }

    /**
     * 查询审计日志
     */
    public function query(array $filters = []): array
    {
        $query = DB::table('ai_audit_logs');

        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (isset($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        if (isset($filters['resource_type'])) {
            $query->where('resource_type', $filters['resource_type']);
        }

        if (isset($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }

        return $query->orderBy('created_at', 'desc')
            ->limit($filters['limit'] ?? 100)
            ->get()
            ->toArray();
    }

    /**
     * 生成合规报告
     */
    public function generateComplianceReport(string $period, array $options = []): array
    {
        $startDate = now()->subDays(30)->toDateString();
        $endDate   = now()->toDateString();

        $logs = $this->query([
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'limit'      => 10000,
        ]);

        return [
            'period'       => $period,
            'start_date'   => $startDate,
            'end_date'     => $endDate,
            'total_events' => count($logs),
            'summary'      => $this->generateSummary($logs),
            'generated_at' => now(),
        ];
    }

    /**
     * 生成摘要
     */
    protected function generateSummary(array $logs): array
    {
        $summary = [
            'by_action' => [],
            'by_user'   => [],
            'by_status' => [],
        ];

        foreach ($logs as $log) {
            // 按动作统计
            $action                        = $log->action;
            $summary['by_action'][$action] = ($summary['by_action'][$action] ?? 0) + 1;

            // 按用户统计
            $userId                      = $log->user_id ?? 'anonymous';
            $summary['by_user'][$userId] = ($summary['by_user'][$userId] ?? 0) + 1;

            // 按状态统计
            $status                        = $log->status;
            $summary['by_status'][$status] = ($summary['by_status'][$status] ?? 0) + 1;
        }

        return $summary;
    }
}
