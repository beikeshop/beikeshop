<?php

namespace Beike\Ai\Services\Rendering;

class Message
{
    public function __construct(
        public readonly string $type,
        public readonly array $data,
        public readonly ?string $summary = null,
        public readonly array $meta = [],
    ) {}

    public function toArray(): array
    {
        $result = [
            'type' => $this->type,
            'data' => $this->data,
        ];

        if ($this->summary !== null) {
            $result['summary'] = $this->summary;
        }

        if ($this->meta !== []) {
            $result['meta'] = $this->meta;
        }

        return $result;
    }

    public static function text(string $text): self
    {
        return new self('text', ['message' => $text]);
    }

    public static function image(array $data): self
    {
        return new self('image', $data);
    }

    public static function card(array $data, ?string $summary = null): self
    {
        return new self('card', $data, $summary);
    }

    public static function table(array $data): self
    {
        return new self('table', $data);
    }

    public static function confirmation(array $data): self
    {
        return new self('confirmation', $data);
    }

    public static function list(array $data): self
    {
        return new self('list', $data);
    }

    public static function fromArray(array $arr): self
    {
        return new self(
            type: $arr['type']       ?? 'text',
            data: $arr['data']       ?? [],
            summary: $arr['summary'] ?? null,
            meta: $arr['meta']       ?? [],
        );
    }
}
