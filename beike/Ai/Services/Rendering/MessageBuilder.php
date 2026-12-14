<?php

namespace Beike\Ai\Services\Rendering;

class MessageBuilder
{
    private HtmlSanitizer $sanitizer;

    private ?string $explicitType = null;

    private array $data = [];

    private ?string $summary = null;

    private array $meta = [];

    public function __construct(?HtmlSanitizer $sanitizer = null)
    {
        $this->sanitizer = $sanitizer ?? new HtmlSanitizer;
    }

    public function type(string $type): self
    {
        $this->explicitType = $type;

        return $this;
    }

    public function data(array $data): self
    {
        $this->data = $data;

        return $this;
    }

    public function summary(?string $summary): self
    {
        $this->summary = $summary;

        return $this;
    }

    public function meta(array $meta): self
    {
        $this->meta = $meta;

        return $this;
    }

    public function build(mixed $toolResult): Message
    {
        $data = $this->parseToolResult($toolResult);
        $type = $this->determineType($data);

        if ($this->needsHtmlSanitization($type)) {
            $data = $this->sanitizer->sanitizeFields($data);
        }

        return new Message(
            type: $type,
            data: $data,
            summary: $this->summary,
            meta: array_merge($this->meta, ['built_at' => date('c')])
        );
    }

    private function parseToolResult(mixed $result): array
    {
        if (is_string($result)) {
            $trimmed = trim($result);
            if (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')) {
                try {
                    return json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
                } catch (\JsonException $e) {
                    return ['message' => $result];
                }
            }

            return ['message' => $result];
        }

        if (is_array($result)) {
            return $result;
        }

        return ['message' => (string) $result];
    }

    private function determineType(array $data): string
    {
        if ($this->explicitType !== null) {
            return $this->explicitType;
        }

        $type = $data['_type'] ?? null;
        if ($type !== null) {
            unset($data['_type']);

            return $type;
        }

        return TypeInferenceRules::infer($data);
    }

    private function needsHtmlSanitization(string $type): bool
    {
        return in_array($type, [TypeInferenceRules::TYPE_CARD, TypeInferenceRules::TYPE_TABLE], true);
    }

    public static function create(): self
    {
        return new self;
    }

    public static function buildText(string $text): Message
    {
        return (new self)->type('text')->data(['message' => $text])->build(['message' => $text]);
    }

    public static function buildCard(array $data, ?string $summary = null): Message
    {
        return (new self)->type('card')->summary($summary)->build($data);
    }
}
