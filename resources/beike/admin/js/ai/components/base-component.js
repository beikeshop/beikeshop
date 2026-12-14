import { AiChatI18n } from '../i18n';

class BaseComponent {
    constructor(templateRenderer) {
        this.templateRenderer = templateRenderer;
    }

    async render(data, meta = {}) {
        throw new Error('render() must be implemented by subclass');
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    looksLikeHtml(text) {
        return /<[a-z][\s\S]*>/i.test(text);
    }

    t(key, replacements = {}) {
        if (typeof AiChatI18n !== 'undefined' && typeof AiChatI18n.t === 'function') {
            return AiChatI18n.t(key, replacements);
        }

        return key;
    }

    brokenImageDataUrl(label) {
        const safeLabel = String(label || '').replace(/[<>&"']/g, '');
        const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="200" height="120"><rect fill="#f5f5f5" width="200" height="120"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#999" font-size="14">${safeLabel}</text></svg>`;

        return `data:image/svg+xml,${encodeURIComponent(svg)}`;
    }
}

export { BaseComponent };
