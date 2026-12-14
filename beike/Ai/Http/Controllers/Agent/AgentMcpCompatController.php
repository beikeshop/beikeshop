<?php

namespace Beike\Ai\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\Mcp\ToolAdapter;
use Beike\Ai\Support\ToolExecutionContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Ai\Tools\Request as AiRequest;

class AgentMcpCompatController extends Controller
{
    public function tools(AiExtensionService $extensionService): JsonResponse
    {
        $allowedTools = $this->allowedTools();
        $toolItems    = [];

        foreach ($extensionService->getToolRegistrations() as $toolName => $toolClass) {
            if (! $this->canAccessTool($toolName, $allowedTools)) {
                continue;
            }

            try {
                $tool   = app($toolClass);
                $schema = ToolAdapter::toMcpFormat($tool, $toolName);

                $toolItems[] = [
                    'name'         => $toolName,
                    'description'  => $tool->description(),
                    'input_schema' => $schema['inputSchema'] ?? ['type' => 'object'],
                ];
            } catch (\Throwable $e) {
                // Skip tools that fail to resolve, avoiding exposure of internal errors.
                continue;
            }
        }

        return response()->json([
            'success' => true,
            'data'    => $toolItems,
        ]);
    }

    public function call(Request $request, AiExtensionService $extensionService): JsonResponse
    {
        $payload = $request->validate([
            'tool'                => 'required|string',
            'arguments'           => 'nullable|array',
            'confirmation_id'     => 'nullable|string',
            'confirmation_bypass' => 'nullable|boolean',
        ]);

        $toolName     = trim((string) $payload['tool']);
        $allowedTools = $this->allowedTools();

        if (! $this->canAccessTool($toolName, $allowedTools)) {
            return response()->json([
                'success' => false,
                'message' => 'API Key 无权限执行此工具',
            ], 403);
        }

        if (! $extensionService->hasTool($toolName)) {
            return response()->json([
                'success' => false,
                'message' => '工具不存在',
            ], 404);
        }

        $arguments = $payload['arguments'] ?? [];
        if (! is_array($arguments)) {
            $arguments = [];
        }

        if (! empty($payload['confirmation_id'])) {
            $arguments['__confirmation_id'] = (string) $payload['confirmation_id'];
        }

        if (($payload['confirmation_bypass'] ?? false) === true) {
            $arguments['__confirmation_bypass'] = true;
        }

        $context                              = app(ToolExecutionContext::class);
        $contextData                          = $context->all();
        $contextData['mcp_current_tool_name'] = $toolName;
        $context->set($contextData);

        try {
            $result = $extensionService->makeTool($toolName)->handle(new AiRequest($arguments));

            $formatted = ToolAdapter::formatToolResult($result);

            return response()->json([
                'success' => true,
                'data'    => $formatted,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    private function allowedTools(): ?array
    {
        $allowed = app(ToolExecutionContext::class)->mcpAllowedTools();

        if ($allowed === null) {
            return null;
        }

        if ($allowed === []) {
            return [];
        }

        return array_values(array_filter(array_map(static fn ($item) => is_string($item) ? trim($item) : '', $allowed)));
    }

    private function canAccessTool(string $toolName, ?array $allowedTools): bool
    {
        if ($allowedTools === null) {
            return true;
        }

        if ($allowedTools === []) {
            return false;
        }

        return in_array($toolName, $allowedTools, true);
    }
}
