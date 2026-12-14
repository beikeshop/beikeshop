<?php

namespace Beike\Ai\Services\Router;

use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\Intent\IntentResult;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\ObjectSchema;

class ToolRouter
{
    protected AiExtensionService $extension;

    protected OutputFormatter $formatter;

    public function __construct(
        AiExtensionService $extension,
        OutputFormatter $formatter
    ) {
        $this->extension = $extension;
        $this->formatter = $formatter;
    }

    /**
     * 执行工具调用
     */
    public function route(IntentResult $intent): array
    {
        $toolName = $intent->toolName;

        if (! $toolName) {
            return $this->formatError('No tool specified');
        }

        // 检查置信度：不满足阈值需要确认
        if ($intent->requiresConfirmation()) {
            return $this->formatNeedsConfirmation($intent);
        }

        try {
            $tool = $this->extension->makeTool($toolName);

            $result = $tool->execute($intent->parameters);

            return $this->formatter->format($result, [
                'intent' => $intent->intent,
                'tool'   => $toolName,
            ]);
        } catch (\InvalidArgumentException $e) {
            Log::warning('Tool not found', ['tool' => $toolName]);

            return $this->formatError("Tool [{$toolName}] not found");
        } catch (\Throwable $e) {
            Log::error('Tool execution failed', [
                'tool'  => $toolName,
                'error' => $e->getMessage(),
            ]);

            return $this->formatError("Tool execution failed: {$e->getMessage()}");
        }
    }

    /**
     * 返回需要确认的响应
     */
    protected function formatNeedsConfirmation(IntentResult $intent): array
    {
        return [
            'success' => false,
            'error'   => 'NEEDS_CONFIRMATION',
            'data'    => [
                'intent'     => $intent->intent,
                'confidence' => $intent->confidence,
                'reasoning'  => $intent->reasoning,
                'parameters' => $intent->parameters,
            ],
        ];
    }

    /**
     * 验证参数
     */
    public function validateParameters(string $toolName, array $parameters): array
    {
        $errors = [];

        try {
            $tool = $this->extension->makeTool($toolName);
        } catch (\InvalidArgumentException $e) {
            return ["Tool [{$toolName}] not found"];
        }

        $factory     = new JsonSchemaTypeFactory;
        $schemaArray = (new ObjectSchema($tool->schema($factory)))->toSchema();

        foreach ($schemaArray['required'] ?? [] as $field) {
            if (! isset($parameters[$field]) || $parameters[$field] === '') {
                $errors[] = "Missing required parameter: {$field}";
            }
        }

        return $errors;
    }

    protected function formatError(string $message): array
    {
        return [
            'success' => false,
            'error'   => $message,
            'data'    => null,
        ];
    }
}
