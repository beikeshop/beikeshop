import { BaseComponent } from './base-component';

class TextComponent extends BaseComponent {
    unwrapToolResultMessage(text) {
        if (typeof text !== 'string') {
            return text;
        }

        const trimmed = text.trim();
        if (!trimmed.startsWith('{') || !trimmed.includes('"success"')) {
            return text;
        }

        try {
            const parsed = JSON.parse(trimmed);
            if (!parsed || typeof parsed !== 'object' || !Object.prototype.hasOwnProperty.call(parsed, 'success')) {
                return text;
            }

            const meta = parsed.meta;
            const looksLikeToolEnvelope = (meta && typeof meta === 'object' && (meta.tool || meta.type || meta.category))
                || Object.prototype.hasOwnProperty.call(parsed, 'data');

            if (!looksLikeToolEnvelope) {
                return text;
            }

            const message = String(parsed.message || parsed.error || '').trim();
            if (message !== '') {
                return message;
            }

            if (parsed.success !== false && parsed.data !== null && parsed.data !== undefined) {
                return '';
            }

            return text;
        } catch (error) {
            return text;
        }
    }

    async render(data, meta = {}) {
        const rawText = data.message || data.text || '';
        const text = this.unwrapToolResultMessage(rawText);

        // 没有实际文本内容时返回空字符串，触发 renderMessageWithRenderer 的
        // fallback 逻辑（renderContent），由它来处理对象/数组等复杂数据格式
        if (!text) {
            return '';
        }

        return `<div class="message-text">${this.escapeHtml(text).replace(/\n/g, '<br>')}</div>`;
    }
}

export { TextComponent };
