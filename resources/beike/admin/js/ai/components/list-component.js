import { BaseComponent } from './base-component';
import { AiFieldLabels } from '../field-labels';

class ListComponent extends BaseComponent {
    formatItemLabel(key) {
        if (typeof AiFieldLabels !== 'undefined') {
            return AiFieldLabels.humanizeKey(key);
        }

        return String(key || '').replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
    }

    formatItemValue(key, value) {
        if (typeof AiFieldLabels !== 'undefined') {
            return AiFieldLabels.humanizeValue(key, value);
        }

        if (typeof value === 'boolean') {
            return value ? this.t('common.yes') : this.t('common.no');
        }

        return value;
    }

    renderObjectItem(item) {
        let html = '<dl class="message-list-item-details">';
        for (const [key, value] of Object.entries(item)) {
            if (String(key).startsWith('_')) {
                continue;
            }

            html += `<div class="detail-item">
                <dt class="label">${this.escapeHtml(this.formatItemLabel(key))}</dt>
                <dd class="value">${this.escapeHtml(String(this.formatItemValue(key, value) ?? ''))}</dd>
            </div>`;
        }
        html += '</dl>';
        return html;
    }

    async render(data, meta = {}) {
        const items = data.items || [];
        if (items.length === 0) {
            return `<div class="message-empty">${this.escapeHtml(this.t('common.no_data'))}</div>`;
        }

        let html = `<div class="message-list"><ul>`;
        for (const item of items) {
            if (typeof item === 'object' && item !== null && !Array.isArray(item)) {
                html += `<li>${this.renderObjectItem(item)}</li>`;
            } else {
                html += `<li>${this.escapeHtml(String(item ?? ''))}</li>`;
            }
        }
        html += `</ul></div>`;

        return html;
    }
}

export { ListComponent };
