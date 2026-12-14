<?php

namespace Beike\Ai\Support;

class AiFieldLabels
{
    protected function aiLangPrefix(): string
    {
        return (string) config('ai.field_labels.ai_lang_prefix', 'admin.ai');
    }

    /**
     * @return array<int, string>
     */
    public function keyNamespaces(): array
    {
        return (array) config('ai.field_labels.key_namespaces', [
            'admin.ai.field',
            'order',
            'admin.order',
            'customer',
            'product',
            'common',
        ]);
    }

    public function humanizeKey(string $key): string
    {
        $normalized = strtolower(trim($key));
        if ($normalized === '') {
            return $key;
        }

        foreach ($this->keyNamespaces() as $namespace) {
            $translationKey = "{$namespace}.{$normalized}";
            $label          = trans($translationKey);
            if ($label !== $translationKey) {
                return $label;
            }
        }

        return str_replace('_', ' ', $key);
    }

    public function humanizeValue(?string $key, mixed $value): mixed
    {
        if ($value === null) {
            return $value;
        }

        if (is_bool($value)) {
            return trans($value ? 'common.yes' : 'common.no');
        }

        if (! is_scalar($value)) {
            return $value;
        }

        $normalizedKey   = strtolower(trim((string) $key));
        $normalizedValue = strtolower(trim((string) $value));

        if ($normalizedValue === '') {
            return $value;
        }

        $aiValueKey = $this->aiLangPrefix() . ".value.{$normalizedKey}.{$normalizedValue}";
        $aiLabel    = trans($aiValueKey);
        if ($aiLabel !== $aiValueKey) {
            return $aiLabel;
        }

        $namespaces = $this->valueNamespacesForKey($normalizedKey);
        foreach ($namespaces as $namespace) {
            $translationKey = "{$namespace}.{$normalizedValue}";
            $label          = trans($translationKey);
            if ($label !== $translationKey) {
                return $label;
            }
        }

        if (in_array($normalizedKey, ['active', 'notify'], true)) {
            return match ($normalizedValue) {
                '1', 'true', 'yes' => trans('common.yes'),
                '0', 'false', 'no'  => trans('common.no'),
                default             => $value,
            };
        }

        return $value;
    }

    /**
     * @return array{keys: array<string, string>, valuesByKey: array<string, array<string, string>>}
     */
    public function toClientDictionary(): array
    {
        $dictionary = [
            'keys'        => [],
            'valuesByKey' => [],
        ];

        foreach ($this->definedAiFieldLabels() as $key => $label) {
            $dictionary['keys'][$key] = $label;
        }

        foreach ($this->clientKeys() as $key) {
            $dictionary['keys'][$key] = $this->humanizeKey($key);
        }

        foreach ($this->definedAiValueMaps() as $fieldKey => $valueMap) {
            if (! is_array($valueMap)) {
                continue;
            }

            if (! isset($dictionary['valuesByKey'][$fieldKey])) {
                $dictionary['valuesByKey'][$fieldKey] = [];
            }

            foreach ($valueMap as $value => $label) {
                $dictionary['valuesByKey'][$fieldKey][(string) $value] = (string) $label;
            }
        }

        foreach ($this->clientValueMaps() as $fieldKey => $values) {
            if (! isset($dictionary['valuesByKey'][$fieldKey])) {
                $dictionary['valuesByKey'][$fieldKey] = [];
            }

            foreach ($values as $value) {
                $dictionary['valuesByKey'][$fieldKey][(string) $value] = (string) $this->humanizeValue($fieldKey, $value);
            }
        }

        /** @var array{keys: array<string, string>, valuesByKey: array<string, array<string, string>>} $filtered */
        $filtered = hook_filter('ai.ui.field_labels', $dictionary);

        return $filtered;
    }

    /**
     * @return array<string, string>
     */
    protected function definedAiFieldLabels(): array
    {
        $fields = trans($this->aiLangPrefix() . '.field');

        if (! is_array($fields)) {
            return [];
        }

        $labels = [];
        foreach ($fields as $key => $label) {
            if (is_string($key) && (is_string($label) || is_numeric($label))) {
                $labels[$key] = (string) $label;
            }
        }

        return $labels;
    }

    /**
     * @return array<string, array<string, string>>
     */
    protected function definedAiValueMaps(): array
    {
        $groups = trans($this->aiLangPrefix() . '.value');

        if (! is_array($groups)) {
            return [];
        }

        $maps = [];
        foreach ($groups as $fieldKey => $valueMap) {
            if (! is_string($fieldKey) || ! is_array($valueMap)) {
                continue;
            }

            $maps[$fieldKey] = [];
            foreach ($valueMap as $value => $label) {
                if (is_string($value) && (is_string($label) || is_numeric($label))) {
                    $maps[$fieldKey][$value] = (string) $label;
                }
            }
        }

        return $maps;
    }

    /**
     * @return array<int, string>
     */
    protected function clientKeys(): array
    {
        return (array) config('ai.field_labels.client_keys', []);
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function clientValueMaps(): array
    {
        return (array) config('ai.field_labels.client_value_maps', []);
    }

    /**
     * @return array<int, string>
     */
    protected function valueNamespacesForKey(string $normalizedKey): array
    {
        $configured = config("ai.field_labels.value_namespaces_by_key.{$normalizedKey}");
        if (is_array($configured) && $configured !== []) {
            return array_values(array_filter(array_map('strval', $configured)));
        }

        return match ($normalizedKey) {
            'status', 'old_status', 'new_status' => ['order', 'customer'],
            default                                => ['order', 'customer', 'product', 'common'],
        };
    }
}
