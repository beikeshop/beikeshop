import { ComponentRegistry } from './ComponentRegistry';
import { LegacyMessageAdapter } from './LegacyMessageAdapter';
import { AiChatI18n } from './i18n';

class MessageRenderer {
    constructor(registry = null) {
        this.registry = registry || new ComponentRegistry();
        this.legacyAdapter = new LegacyMessageAdapter();
    }

    async render(message) {
        if (this.isLegacyFormat(message)) {
            message = this.legacyAdapter.adapt(message);
        }

        const type = message.type || 'text';
        const data = message.data || {};
        const meta = message.meta || {};

        const componentDefinition = this.registry.get(type);
        const component = typeof componentDefinition === 'function'
            ? new componentDefinition()
            : componentDefinition;

        if (component && typeof component.render === 'function') {
            return await component.render(data, meta);
        }

        return this.renderFallback(type, data);
    }

    renderFallback(type, data) {
        const candidate = data?.message || data?.text || '';
        if (typeof candidate === 'string' && candidate.trim() !== '') {
            const div = document.createElement('div');
            div.textContent = candidate.trim();
            return `<div class="message-text"><div class="text-content">${div.innerHTML.replace(/\n/g, '<br>')}</div></div>`;
        }

        return `<div class="message-text"><div class="text-content">${typeof AiChatI18n !== 'undefined' ? AiChatI18n.t('empty.no_content') : 'No content'}</div></div>`;
    }

    isLegacyFormat(message) {
        if (!message || typeof message !== 'object') {
            return false;
        }
        return !!(message.tool_meta || message.blocks ||
                  (message.type && message.content && !message.data));
    }
}

export { MessageRenderer };
