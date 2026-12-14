<?php

namespace Beike\Ai\Services\Mcp;

use Beike\Ai\Services\Tool\Tools\BaseTool;
use Illuminate\JsonSchema\JsonSchema as JsonSchemaFactory;

/**
 * Adapts Beike AI Tools to MCP format
 */
class ToolAdapter
{
    /**
     * Convert tool to MCP format
     */
    public static function toMcpFormat(BaseTool $tool, ?string $toolName = null): array
    {
        $schema = JsonSchemaFactory::object(
            fn (JsonSchemaFactory $schema) => $tool->schema($schema),
        )->toArray();

        $schema['properties'] ??= (object) [];

        return [
            'name'        => $toolName ?? $tool->getToolName(),
            'description' => $tool->description(),
            'inputSchema' => $schema,
        ];
    }

    /**
     * Decode tool handle() output and strip Admin UI-only fields for MCP consumers.
     *
     * @return array<string, mixed>|string
     */
    public static function formatToolResult(mixed $result): array|string
    {
        return self::stripMcpUiFields(self::normalizeToolResult($result));
    }

    /**
     * @return array<string, mixed>|string
     */
    public static function normalizeToolResult(mixed $result): array|string
    {
        if (is_string($result)) {
            $decoded = json_decode($result, true);

            return is_array($decoded) ? $decoded : $result;
        }

        if (is_array($result)) {
            return $result;
        }

        return (string) $result;
    }

    /**
     * @param array<string, mixed>|string $payload
     * @return array<string, mixed>|string
     */
    public static function stripMcpUiFields(array|string $payload): array|string
    {
        if (! is_array($payload)) {
            return $payload;
        }

        if (isset($payload['data']) && is_array($payload['data'])) {
            $payload['data'] = self::stripUiKeysFromData($payload['data']);
        }

        if (isset($payload['meta']) && is_array($payload['meta'])) {
            unset($payload['meta']['render_binding']);
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected static function stripUiKeysFromData(array $data): array
    {
        if (($data['type'] ?? '') === 'data_entry_form') {
            unset(
                $data['type'],
                $data['write_tool'],
                $data['title'],
                $data['summary'],
                $data['submit_label'],
                $data['cancel_label'],
                $data['fields'],
                $data['initial_values'],
            );
        }

        unset($data['html'], $data['form_helper'], $data['selection_helper'], $data['ui']);

        return $data;
    }
}
