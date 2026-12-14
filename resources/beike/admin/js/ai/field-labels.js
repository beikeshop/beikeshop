import { AiChatI18n } from './i18n';

/**
 * AI 结构化字段标签注册表。
 * 默认字典由服务端 lang 解析后通过 #ai-agent-config 注入。
 */
const AiFieldLabels = (() => {
    const registry = {
        keys: Object.create(null),
        valuesByKey: Object.create(null),
        valueResolvers: Object.create(null),
    };

    function normalizeKey(key) {
        return String(key || '').trim().toLowerCase();
    }

    function mergeMap(target, source) {
        if (!source || typeof source !== 'object') {
            return;
        }

        Object.keys(source).forEach((key) => {
            target[normalizeKey(key)] = source[key];
        });
    }

    function mergeValueMap(fieldKey, source) {
        const normalizedFieldKey = normalizeKey(fieldKey);
        if (!source || typeof source !== 'object') {
            return;
        }

        if (!registry.valuesByKey[normalizedFieldKey]) {
            registry.valuesByKey[normalizedFieldKey] = Object.create(null);
        }

        Object.keys(source).forEach((valueKey) => {
            registry.valuesByKey[normalizedFieldKey][String(valueKey).trim().toLowerCase()] = source[valueKey];
        });
    }

    function configure(config = {}) {
        if (config.keys) {
            mergeMap(registry.keys, config.keys);
        }

        if (config.valuesByKey) {
            Object.keys(config.valuesByKey).forEach((fieldKey) => {
                mergeValueMap(fieldKey, config.valuesByKey[fieldKey]);
            });
        }
    }

    function registerKeys(keyMap = {}) {
        mergeMap(registry.keys, keyMap);
    }

    function registerValues(fieldKey, valueMap = {}) {
        mergeValueMap(fieldKey, valueMap);
    }

    function registerValueResolver(fieldKey, resolver) {
        const normalizedFieldKey = normalizeKey(fieldKey);
        if (typeof resolver === 'function') {
            registry.valueResolvers[normalizedFieldKey] = resolver;
        }
    }

    function fallbackHumanizeKey(key) {
        return String(key || '')
            .replace(/[_-]/g, ' ')
            .replace(/\b\w/g, (char) => char.toUpperCase());
    }

    function humanizeKey(key) {
        const normalized = normalizeKey(key);
        if (registry.keys[normalized]) {
            return registry.keys[normalized];
        }

        return fallbackHumanizeKey(key);
    }

    function formatObjectDisplayValue(value) {
        if (!value || typeof value !== 'object' || Array.isArray(value)) {
            return undefined;
        }

        const preferredKeys = ['name', 'title', 'label', 'text', 'email', 'number', 'code'];
        for (const preferredKey of preferredKeys) {
            const candidate = value[preferredKey];
            if (candidate !== null && candidate !== undefined && String(candidate).trim() !== '') {
                return String(candidate).trim();
            }
        }

        if (value.id !== null && value.id !== undefined && String(value.id).trim() !== '') {
            return String(value.id).trim();
        }

        return undefined;
    }

    function formatArrayDisplayValue(value) {
        if (!Array.isArray(value) || value.length === 0) {
            return undefined;
        }

        const parts = value.map((item) => {
            if (item === null || item === undefined) {
                return '';
            }

            if (typeof item === 'object') {
                return formatObjectDisplayValue(item) ?? '';
            }

            return String(item).trim();
        }).filter(Boolean);

        return parts.length > 0 ? parts.join(', ') : undefined;
    }

    function humanizeValue(key, value) {
        if (value === null || value === undefined) {
            return value;
        }

        if (typeof value === 'boolean') {
            const boolMap = registry.valuesByKey.active || registry.valuesByKey.notify;
            if (boolMap) {
                return boolMap[value ? 'true' : 'false'] ?? (value
                    ? (typeof AiChatI18n !== 'undefined' ? AiChatI18n.t('common.yes') : 'Yes')
                    : (typeof AiChatI18n !== 'undefined' ? AiChatI18n.t('common.no') : 'No'));
            }

            return value
                ? (typeof AiChatI18n !== 'undefined' ? AiChatI18n.t('common.yes') : 'Yes')
                : (typeof AiChatI18n !== 'undefined' ? AiChatI18n.t('common.no') : 'No');
        }

        const normalizedKey = normalizeKey(key);
        const resolver = registry.valueResolvers[normalizedKey];
        if (typeof resolver === 'function') {
            const resolved = resolver(value, key);
            if (resolved !== undefined && resolved !== null) {
                return resolved;
            }
        }

        if (typeof value === 'object') {
            if (Array.isArray(value)) {
                const formattedArray = formatArrayDisplayValue(value);
                if (formattedArray !== undefined) {
                    return formattedArray;
                }
            } else {
                const formattedObject = formatObjectDisplayValue(value);
                if (formattedObject !== undefined) {
                    return formattedObject;
                }
            }

            return '-';
        }

        const keyMap = registry.valuesByKey[normalizedKey];
        const normalizedValue = String(value).trim().toLowerCase();

        if (keyMap && Object.prototype.hasOwnProperty.call(keyMap, normalizedValue)) {
            return keyMap[normalizedValue];
        }

        return value;
    }

    return {
        configure,
        registerKeys,
        registerValues,
        registerValueResolver,
        humanizeKey,
        humanizeValue,
    };
})();

export { AiFieldLabels };
