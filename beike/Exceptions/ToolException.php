<?php

namespace Beike\Exceptions;

use Exception;

class ToolException extends Exception
{
    protected string $errorCode;

    protected ?string $toolName;

    protected array $context;

    public function __construct(
        string $message = '',
        string $errorCode = 'TOOL_ERROR',
        ?string $toolName = null,
        array $context = [],
        ?Exception $previous = null
    ) {
        parent::__construct($message, 0, $previous);
        $this->errorCode = $errorCode;
        $this->toolName  = $toolName;
        $this->context   = $context;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getToolName(): ?string
    {
        return $this->toolName;
    }

    public function getContext(): array
    {
        return $this->context;
    }

    public static function notFound(string $toolName): self
    {
        return new self(
            "工具不存在: {$toolName}",
            'TOOL_NOT_FOUND',
            $toolName
        );
    }

    public static function executionFailed(string $toolName, string $reason, array $context = []): self
    {
        return new self(
            "工具执行失败: {$reason}",
            'TOOL_EXECUTION_FAILED',
            $toolName,
            $context
        );
    }

    public static function invalidParameter(string $toolName, string $parameter, $value): self
    {
        return new self(
            "无效的参数: {$parameter}",
            'INVALID_PARAMETER',
            $toolName,
            ['parameter' => $parameter, 'value' => $value]
        );
    }
}
