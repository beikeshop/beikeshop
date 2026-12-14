<?php

namespace Beike\Ai\Http\Controllers;

use Beike\Ai\Services\Workflow\AgentOrchestrator;
use Beike\Ai\Services\Workflow\WorkflowDefinition;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class WorkflowController extends Controller
{
    protected AgentOrchestrator $orchestrator;

    public function __construct(AgentOrchestrator $orchestrator)
    {
        $this->orchestrator = $orchestrator;
    }

    /**
     * 执行工作流
     */
    public function execute(Request $request)
    {
        $data = $request->validate([
            'workflow' => 'required|array',
            'input'    => 'required|string',
            'context'  => 'array',
        ]);

        $workflow = WorkflowDefinition::fromArray($data['workflow']);
        $result   = $this->orchestrator->executeWorkflow(
            $workflow,
            $data['input'],
            $data['context'] ?? []
        );

        return response()->json([
            'code' => 200,
            'data' => $result->toArray(),
        ]);
    }

    /**
     * 获取工作流状态
     */
    public function status(string $id)
    {
        // 从数据库获取工作流状态
        return response()->json([
            'code' => 200,
            'data' => [
                'workflow_id' => $id,
                'status'      => 'completed',
            ],
        ]);
    }
}
