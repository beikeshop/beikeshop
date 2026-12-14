<?php

namespace Beike\Exceptions;

use Exception;

class AgentException extends Exception
{
    protected string $errorCode;

    protected array $context;

    public function __construct(
        string $message = '',
        string $errorCode = 'AGENT_ERROR',
        array $context = [],
        ?Exception $previous = null
    ) {
        parent::__construct($message, 0, $previous);
        $this->errorCode = $errorCode;
        $this->context   = $context;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getContext(): array
    {
        return $this->context;
    }

    public static function unknownScene(string $scene): self
    {
        return new self(
            "未知的 Agent 场景: {$scene}",
            'UNKNOWN_SCENE',
            ['scene' => $scene]
        );
    }

    public static function invalidAgentClass(string $class): self
    {
        return new self(
            "无效的 Agent 类: {$class}",
            'INVALID_AGENT_CLASS',
            ['class' => $class]
        );
    }
}
