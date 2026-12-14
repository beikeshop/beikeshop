<?php

namespace Beike\Ai\Services\Mcp;

use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Ai\Support\ToolExecutionContext;
use Laravel\Ai\Tools\Request as AiRequest;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class McpToolAdapter extends Tool
{
    protected string $toolName;

    protected BaseTool $baseTool;

    public function __construct(string $name, BaseTool $tool)
    {
        $this->toolName    = $name;
        $this->baseTool    = $tool;
        $this->name        = $name;
        $this->description = $tool->description();
    }

    public function schema($schema): array
    {
        return $this->baseTool->schema($schema);
    }

    public function outputSchema($schema): array
    {
        return [];
    }

    public function handle(Request $request): Response
    {
        if (! $this->isToolAllowed()) {
            return Response::error('Tool not allowed for this API Key');
        }

        try {
            $context = app(ToolExecutionContext::class);
            if ($request->sessionId()) {
                $context->set(array_merge($context->all(), [
                    'mcp_session_id' => $request->sessionId(),
                ]));
            }

            $aiRequest = new AiRequest($request->all());
            $result    = $this->baseTool->handle($aiRequest);

            return $this->adaptResponse($result);
        } catch (\Throwable $e) {
            return Response::json([
                'success' => false,
                'code'    => ToolResponseCode::SYSTEM_ERROR,
                'message' => 'Tool execution failed: ' . $e->getMessage(),
                'data'    => null,
                'meta'    => [
                    'tool' => $this->toolName,
                ],
            ]);
        }
    }

    protected function isToolAllowed(): bool
    {
        $context      = app(ToolExecutionContext::class);
        $allowedTools = $context->mcpAllowedTools();

        if ($allowedTools === null) {
            return true;
        }

        if ($allowedTools === []) {
            return false;
        }

        return in_array($this->toolName, $allowedTools, true);
    }

    protected function adaptResponse(mixed $result): Response
    {
        $payload = ToolAdapter::formatToolResult($result);

        if (! is_array($payload)) {
            return Response::text((string) $payload);
        }

        return Response::json($payload);
    }

    public function getToolName(): string
    {
        return $this->toolName;
    }

    public function getBaseTool(): BaseTool
    {
        return $this->baseTool;
    }
}
