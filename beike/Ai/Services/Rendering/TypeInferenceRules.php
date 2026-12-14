<?php

namespace Beike\Ai\Services\Rendering;

class TypeInferenceRules
{
    public const TYPE_TEXT = 'text';

    public const TYPE_IMAGE = 'image';

    public const TYPE_TABLE = 'table';

    public const TYPE_CARD = 'card';

    public const TYPE_CONFIRMATION = 'confirmation';

    public const TYPE_LIST = 'list';

    public static function infer(array $data): string
    {
        if (self::isConfirmation($data)) {
            return self::TYPE_CONFIRMATION;
        }

        if (self::isImage($data)) {
            return self::TYPE_IMAGE;
        }

        if (self::isList($data)) {
            return self::TYPE_LIST;
        }

        if (self::isTable($data)) {
            return self::TYPE_TABLE;
        }

        if (self::isCard($data)) {
            return self::TYPE_CARD;
        }

        return self::TYPE_TEXT;
    }

    public static function isConfirmation(array $data): bool
    {
        return ($data['confirmation_required'] ?? false) === true;
    }

    public static function isImage(array $data): bool
    {
        return isset($data['image_url']) || isset($data['thumbnail_url']);
    }

    public static function isTable(array $data): bool
    {
        if (isset($data['items']) && is_array($data['items']) && count($data['items']) > 0) {
            return self::isSequentialArray($data['items']);
        }

        if (self::isSequentialArray($data) && count($data) > 0) {
            $first = reset($data);

            return is_array($first);
        }

        return false;
    }

    public static function isCard(array $data): bool
    {
        if (self::isSequentialArray($data)) {
            return false;
        }

        $count = count($data);

        return $count >= 2;
    }

    public static function isList(array $data): bool
    {
        if (! isset($data['items']) || ! is_array($data['items'])) {
            return false;
        }

        if (count($data['items']) === 0) {
            return false;
        }

        $first = reset($data['items']);

        return ! is_array($first);
    }

    public static function isSequentialArray(array $arr): bool
    {
        if (count($arr) === 0) {
            return true;
        }

        return array_keys($arr) === range(0, count($arr) - 1);
    }

    public static function getAllowedTypes(): array
    {
        return [
            self::TYPE_TEXT,
            self::TYPE_IMAGE,
            self::TYPE_TABLE,
            self::TYPE_CARD,
            self::TYPE_CONFIRMATION,
            self::TYPE_LIST,
        ];
    }

    public static function isValidType(string $type): bool
    {
        return in_array($type, self::getAllowedTypes(), true);
    }
}
