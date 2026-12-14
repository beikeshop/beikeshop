<?php

namespace Beike\Ai\Http\Controllers\Admin;

use Beike\Ai\Models\AiWorkflow;
use Beike\Ai\Services\Workflow\AgentOrchestrator;
use Beike\Ai\Services\Workflow\WorkflowDefinition;
use Beike\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AiWorkflowController extends AbstractAiAdminController
{
    public function createWorkflow(Request $request): JsonResponse
    {
        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'workflow_id' => 'nullable|string|max:100',
            'definition'  => 'required|array',
            'context'     => 'nullable|array',
        ]);

        $workflowId = trim((string) ($data['workflow_id'] ?? ($data['definition']['id'] ?? '')));
        if ($workflowId === '') {
            $workflowId = 'wf_' . Str::uuid()->toString();
        }

        $definition          = $data['definition'];
        $definition['id']    = $definition['id']   ?? $workflowId;
        $definition['name']  = $definition['name'] ?? $data['name'];
        $definition['steps'] = is_array($definition['steps'] ?? null) ? $definition['steps'] : [];

        $workflow = AiWorkflow::query()->create([
            'workflow_id' => $workflowId,
            'name'        => $data['name'],
            'definition'  => $definition,
            'status'      => 'draft',
            'context'     => $data['context'] ?? [],
            'user_id'     => $user->id        ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => '工作流创建成功',
            'data'    => $workflow,
        ]);
    }

    public function executeWorkflow(Request $request, string $id): JsonResponse
    {
        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $workflow = $this->findWorkflow($id);
        if (! $workflow) {
            return $this->jsonError('NOT_FOUND', '工作流不存在', 404);
        }

        if (! $this->canAccessWorkflow($workflow, $user)) {
            return $this->jsonError('FORBIDDEN', '无权执行该工作流', 403);
        }

        $payload = $request->validate([
            'input'   => 'nullable|string|max:5000',
            'context' => 'nullable|array',
        ]);

        try {
            $workflowDef = WorkflowDefinition::fromArray(is_array($workflow->definition) ? $workflow->definition : []);
        } catch (\Throwable $e) {
            return $this->jsonError('INVALID_WORKFLOW', '工作流定义格式错误：' . $e->getMessage(), 422);
        }

        try {
            $result = app(AgentOrchestrator::class)->executeWorkflow(
                $workflowDef,
                (string) ($payload['input'] ?? ''),
                array_merge($workflow->context ?? [], $payload['context'] ?? [], [
                    'admin_user_id' => $user->id ?? null,
                ])
            );

            $resultData = $result->toArray();
            $metadata   = $resultData['metadata'] ?? [];
            $status     = $resultData['success']
                ? 'completed'
                : (($metadata['status'] ?? '') === 'awaiting_approval' ? 'awaiting_approval' : 'failed');

            $workflow->update([
                'status' => $status,
                'result' => $resultData,
            ]);

            return response()->json([
                'success' => true,
                'message' => '工作流执行完成',
                'data'    => [
                    'workflow' => $workflow->fresh(),
                    'result'   => $resultData,
                ],
            ]);
        } catch (\Throwable $e) {
            report($e);
            $workflow->update(['status' => 'failed']);

            return $this->jsonError('WORKFLOW_EXECUTION_FAILED', '执行失败：' . $e->getMessage(), 500);
        }
    }

    public function listWorkflows(Request $request): JsonResponse
    {
        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $query  = AiWorkflow::query()->orderByDesc('updated_at');
        $status = trim((string) $request->input('status', ''));
        if ($status !== '') {
            $query->where('status', $status);
        }

        if (! $user->is_root) {
            $query->where(function ($builder) use ($user) {
                $builder->whereNull('user_id')->orWhere('user_id', $user->id);
            });
        }

        $workflows = $query->paginate(
            min(max((int) $request->input('per_page', 20), 1), 100),
            ['*'],
            'page',
            max((int) $request->input('page', 1), 1)
        );

        return response()->json([
            'success'   => true,
            'data'      => $workflows->items(),
            'total'     => $workflows->total(),
            'page'      => $workflows->currentPage(),
            'per_page'  => $workflows->perPage(),
            'last_page' => $workflows->lastPage(),
        ]);
    }

    public function getWorkflow(string $id): JsonResponse
    {
        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $workflow = $this->findWorkflow($id);
        if (! $workflow) {
            return $this->jsonError('NOT_FOUND', '工作流不存在', 404);
        }

        if (! $this->canAccessWorkflow($workflow, $user)) {
            return $this->jsonError('FORBIDDEN', '无权查看该工作流', 403);
        }

        $workflow->load('steps');

        return response()->json([
            'success' => true,
            'data'    => $workflow,
        ]);
    }

    public function updateWorkflow(Request $request, string $id): JsonResponse
    {
        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $workflow = $this->findWorkflow($id);
        if (! $workflow) {
            return $this->jsonError('NOT_FOUND', '工作流不存在', 404);
        }

        if (! $this->canAccessWorkflow($workflow, $user)) {
            return $this->jsonError('FORBIDDEN', '无权更新该工作流', 403);
        }

        $data = $request->validate([
            'name'       => 'sometimes|string|max:255',
            'definition' => 'sometimes|array',
            'status'     => 'sometimes|string|in:draft,pending,running,awaiting_approval,completed,failed',
            'context'    => 'sometimes|array',
        ]);

        if (isset($data['definition'])) {
            $data['definition']['id']    = $data['definition']['id']   ?? $workflow->workflow_id;
            $data['definition']['name']  = $data['definition']['name'] ?? ($data['name'] ?? $workflow->name);
            $data['definition']['steps'] = is_array($data['definition']['steps'] ?? null)
                ? $data['definition']['steps']
                : [];
        }

        $workflow->update($data);

        return response()->json([
            'success' => true,
            'message' => '工作流更新成功',
            'data'    => $workflow->fresh(),
        ]);
    }

    public function deleteWorkflow(string $id): JsonResponse
    {
        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $workflow = $this->findWorkflow($id);
        if (! $workflow) {
            return $this->jsonError('NOT_FOUND', '工作流不存在', 404);
        }

        if (! $this->canAccessWorkflow($workflow, $user)) {
            return $this->jsonError('FORBIDDEN', '无权删除该工作流', 403);
        }

        $workflow->delete();

        return response()->json([
            'success' => true,
            'message' => '工作流已删除',
        ]);
    }

    private function findWorkflow(string $id): ?AiWorkflow
    {
        return AiWorkflow::query()
            ->where('id', $id)
            ->orWhere('workflow_id', $id)
            ->first();
    }

    private function canAccessWorkflow(AiWorkflow $workflow, AdminUser $user): bool
    {
        if ($user->is_root || $workflow->user_id === null) {
            return true;
        }

        return (int) $workflow->user_id === (int) $user->id
            || $user->can('ai_workflow_manage');
    }
}
