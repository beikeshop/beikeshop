import { BaseComponent } from './base-component';
import { isSelfContainedAiMessageHtml } from '../message-html';
import { AiFieldLabels } from '../field-labels';

class CardComponent extends BaseComponent {
    async render(data, meta = {}) {
        const title = this.extractTitle(data, meta);
        const messageContent = this.renderMessageContent(data);
        const exclude = ['title', 'name', 'summary', 'html', 'message'];

        // 如果内容已经是完整的卡片/块组件，直接返回，不包裹额外结构
        const htmlContent = (typeof data.html === 'string' ? data.html.trim() : '') ||
                           (typeof data.message === 'string' ? data.message.trim() : '');
        if (htmlContent !== '' && typeof isSelfContainedAiMessageHtml === 'function' && isSelfContainedAiMessageHtml(htmlContent)) {
            return htmlContent;
        }

        let html = `<div class="message-card">`;

        if (title) {
            html += `<div class="card-header"><h3>${this.escapeHtml(title)}</h3></div>`;
        }

        html += `<div class="card-body">`;
        if (messageContent) {
            html += `<div class="card-message">${messageContent}</div>`;
        }
        for (const [key, value] of Object.entries(data)) {
            if (this.shouldExclude(key, exclude)) continue;
            html += this.renderField(key, value);
        }
        html += `</div>`;

        html += `</div>`;

        return html;
    }

    extractTitle(data, meta) {
        const candidates = ['title', 'name', 'product_name', 'order_number'];
        for (const key of candidates) {
            if (data[key]) return data[key];
        }
        return meta.summary || null;
    }

    shouldExclude(key, exclude = ['title', 'name', 'summary', 'html', 'message']) {
        return key.startsWith('_') || exclude.includes(key);
    }

    renderMessageContent(data) {
        if (typeof data.html === 'string' && data.html.trim() !== '') {
            return data.html.trim();
        }

        if (typeof data.message === 'string' && data.message.trim() !== '') {
            return this.decodeHtml(data.message.trim(), true);
        }

        return '';
    }

    renderField(key, value) {
        const label = this.humanizeKey(key);
        const renderedValue = this.renderValue(key, this.normalizeFieldValue(key, value));

        return `
            <div class="card-field">
                <span class="field-label">${this.escapeHtml(label)}</span>
                <span class="field-value">${renderedValue}</span>
            </div>
        `;
    }

    normalizeFieldValue(key, value) {
        if (key !== 'addresses' || typeof value !== 'string') {
            return value;
        }

        const trimmed = value.trim();
        if (trimmed === '' || (!trimmed.startsWith('[') && !trimmed.startsWith('{'))) {
            return value;
        }

        try {
            const parsed = JSON.parse(trimmed);
            return Array.isArray(parsed) ? parsed : value;
        } catch (error) {
            return value;
        }
    }

    renderValue(key, value) {
        if (value === null || value === undefined) {
            return '<span class="empty">-</span>';
        }

        if (key === 'addresses' && Array.isArray(value)) {
            return this.renderAddressList(value);
        }

        if (typeof value === 'string') {
            const displayValue = this.humanizeValue(key, value);
            if (this.looksLikeHtml(displayValue) || /&lt;|&gt;/.test(displayValue)) {
                return displayValue;
            }
            return this.escapeHtml(displayValue);
        }

        if (typeof value === 'number' || typeof value === 'boolean') {
            return this.escapeHtml(String(this.humanizeValue(key, value)));
        }

        if (Array.isArray(value)) {
            return this.renderArray(value);
        }

        if (typeof value === 'object') {
            const entries = Object.entries(value).filter(([k]) => !k.startsWith('_'));
            if (entries.length === 0) {
                return '<span class="empty">-</span>';
            }

            return `<div class="nested-object">${
                entries.map(([k, v]) => this.renderField(k, v)).join('')
            }</div>`;
        }

        return this.escapeHtml(String(this.humanizeValue(key, value)));
    }

    renderAddressList(addresses) {
        if (!Array.isArray(addresses) || addresses.length === 0) {
            return '<span class="empty">-</span>';
        }

        const items = addresses.map((address, index) => {
            if (!address || typeof address !== 'object') {
                return `<div class="address-card"><div class="address-card__body">${this.renderValue('', address)}</div></div>`;
            }

            const title = address.name || address.contact_name || this.t('empty.address_fallback', { index: index + 1 });
            const fields = Object.entries(address)
                .filter(([fieldKey]) => !this.shouldExclude(fieldKey, ['name', 'contact_name']))
                .map(([fieldKey, fieldValue]) => this.renderField(fieldKey, fieldValue))
                .join('');

            return `<div class="address-card">
                <div class="address-card__title">${this.escapeHtml(String(title))}</div>
                <div class="address-card__body">${fields}</div>
            </div>`;
        }).join('');

        return `<div class="address-cards">${items}</div>`;
    }

    renderArray(value) {
        if (value.length === 0) {
            return '<span class="empty">-</span>';
        }

        if (typeof value[0] === 'object' && value[0] !== null) {
            const items = value.map(item => {
                if (Array.isArray(item)) {
                    return `<div class="nested-item">${this.renderArray(item)}</div>`;
                }
                if (typeof item === 'object') {
                    const fields = Object.entries(item)
                        .filter(([k]) => !this.shouldExclude(k, ['_type', '_meta']))
                        .map(([k, v]) => this.renderField(k, v))
                        .join('');
                    return `<div class="nested-item">${fields}</div>`;
                }
                return `<li>${this.renderValue('', item)}</li>`;
            }).join('');
            return `<div class="nested-list">${items}</div>`;
        }

        return `<ul>${value.map(item => `<li>${this.renderValue('', item)}</li>`).join('')}</ul>`;
    }

    renderNestedObject(value) {
        const entries = Object.entries(value).filter(([k]) => !k.startsWith('_'));
        if (entries.length === 0) {
            return '<span class="empty">-</span>';
        }

        return `<div class="nested-object">${
            entries.map(([k, v]) => this.renderField(k, v)).join('')
        }</div>`;
    }

    humanizeKey(key) {
        if (typeof AiFieldLabels !== 'undefined') {
            return AiFieldLabels.humanizeKey(key);
        }

        return String(key || '').replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
    }

    humanizeValue(key, value) {
        if (typeof AiFieldLabels !== 'undefined') {
            return AiFieldLabels.humanizeValue(key, value);
        }

        if (typeof value === 'boolean') {
            return value ? this.t('common.yes') : this.t('common.no');
        }

        return value;
    }

    decodeHtml(text, escapeText = false) {
        const div = document.createElement('div');
        const normalized = String(text)
            .replace(/&amp;lt;/gi, '&lt;')
            .replace(/&amp;gt;/gi, '&gt;')
            .replace(/&amp;quot;/gi, '&quot;')
            .replace(/&amp;#0?39;/gi, '&#039;')
            .replace(/&amp;amp;/gi, '&amp;');

        div.innerHTML = normalized;
        const decoded = div.textContent || div.innerText || '';
        return escapeText ? this.escapeHtml(decoded).replace(/\n/g, '<br>') : decoded;
    }
}

export { CardComponent };
