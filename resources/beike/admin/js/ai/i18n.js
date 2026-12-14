/**
 * AI Chat widget UI translations (injected from lang/admin/ai.php via #ai-agent-config).
 */
const AiChatI18n = (() => {
    let messages = {};

    function configure(i18n) {
        messages = i18n && typeof i18n === 'object' ? i18n : {};
    }

    function get() {
        return messages;
    }

    function t(key, replacements = {}) {
        if (!key || typeof key !== 'string') {
            return '';
        }

        const parts = key.split('.');
        let value = messages;

        for (const part of parts) {
            if (value === null || value === undefined || typeof value !== 'object') {
                value = undefined;
                break;
            }
            value = value[part];
        }

        if (typeof value !== 'string') {
            return key;
        }

        return Object.keys(replacements).reduce((result, name) => {
            return result.replace(new RegExp(':' + name, 'g'), String(replacements[name] ?? ''));
        }, value);
    }

    return { configure, get, t };
})();

export { AiChatI18n };
