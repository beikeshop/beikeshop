import { BaseComponent } from './base-component';
import { AiChatI18n } from '../i18n';
import { AiFieldLabels } from '../field-labels';

class TableComponent extends BaseComponent {
    render(data, meta = {}) {
        const items = data.items || [];
        if (items.length === 0) {
            return `<div class="message-empty">${typeof AiChatI18n !== 'undefined' ? AiChatI18n.t('common.no_data') : 'No data'}</div>`;
        }

        const columns = Object.keys(items[0]);

        let html = '<div class="message-table"><div class="table-wrapper"><table>';
        html += this.buildColgroup(columns);
        html += '<thead><tr>';
        for (const col of columns) {
            html += `<th scope="col" class="${this.getColumnClass(col)}">${this.escapeHtml(this.humanizeKey(col))}</th>`;
        }
        html += '</tr></thead><tbody>';

        for (const row of items) {
            html += '<tr>';
            for (const col of columns) {
                html += this.renderCell(col, row[col]);
            }
            html += '</tr>';
        }
        html += '</tbody></table></div></div>';

        return html;
    }

    getColumnClass(col) {
        const key = String(col || '').toLowerCase().replace(/[^a-z0-9_]/g, '_');

        return `ai-col-${key}`;
    }

    buildColgroup(columns) {
        const widthPresets = {
            id: 8,
            number: 21,
            order_number: 21,
            customer: 12,
            customer_name: 12,
            total: 13,
            status: 14,
            created_at: 32,
            updated_at: 32,
        };

        let assigned = 0;
        const unspecified = [];

        columns.forEach((col) => {
            const key = String(col || '').toLowerCase();
            if (widthPresets[key] != null) {
                assigned += widthPresets[key];
            } else {
                unspecified.push(col);
            }
        });

        const remainder = Math.max(0, 100 - assigned);
        const fallbackWidth = unspecified.length > 0
            ? Math.floor(remainder / unspecified.length)
            : 0;

        let html = '<colgroup>';
        columns.forEach((col) => {
            const key = String(col || '').toLowerCase();
            const width = widthPresets[key] != null ? widthPresets[key] : fallbackWidth;
            html += `<col class="${this.getColumnClass(col)}" style="width:${width}%">`;
        });
        html += '</colgroup>';

        return html;
    }

    formatMoney(value) {
        const text = String(value ?? '').trim();
        if (text !== '' && /[^\d.,\s\-+]/.test(text)) {
            return text;
        }

        const num = Number(value);
        if (!Number.isFinite(num)) {
            return text !== '' ? text : '-';
        }

        const symbol = this.getDefaultCurrencySymbol();
        const formatted = num.toLocaleString(undefined, {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2,
        });

        return symbol ? `${symbol}${formatted}` : formatted;
    }

    getDefaultCurrencySymbol() {
        if (typeof window !== 'undefined' && window.aiAgentBootstrapConfig?.currencySymbol) {
            return String(window.aiAgentBootstrapConfig.currencySymbol);
        }

        if (typeof window !== 'undefined' && window.config?.currency_symbol) {
            return String(window.config.currency_symbol);
        }

        return '¥';
    }

    statusBadgeClass(rawStatus) {
        const status = String(rawStatus || '').toLowerCase();
        const map = {
            unpaid: 'ai-status-badge--warning',
            pending: 'ai-status-badge--warning',
            paid: 'ai-status-badge--success',
            completed: 'ai-status-badge--success',
            shipped: 'ai-status-badge--info',
            cancelled: 'ai-status-badge--muted',
            refunded: 'ai-status-badge--muted',
            refunding: 'ai-status-badge--warning',
        };

        return map[status] || 'ai-status-badge--default';
    }

    formatDisplayValue(col, rawValue) {
        const key = String(col || '').toLowerCase();
        if (rawValue === null || rawValue === undefined || rawValue === '') {
            return { type: 'text', value: '-' };
        }

        const humanized = this.humanizeValue(col, rawValue);

        if (key === 'status') {
            return {
                type: 'status',
                value: String(humanized ?? rawValue),
                raw: String(rawValue).toLowerCase(),
            };
        }

        if (['total', 'price', 'amount', 'subtotal'].includes(key)) {
            return { type: 'money', value: this.formatMoney(humanized) };
        }

        if (['number', 'order_number'].includes(key)) {
            return { type: 'mono', value: String(humanized ?? rawValue) };
        }

        if (['created_at', 'updated_at'].includes(key)) {
            return { type: 'datetime', value: String(humanized ?? rawValue) };
        }

        if (key === 'id') {
            return { type: 'id', value: String(humanized ?? rawValue) };
        }

        return { type: 'text', value: String(humanized ?? rawValue) };
    }

    renderCell(col, rawValue) {
        const formatted = this.formatDisplayValue(col, rawValue);
        const colClass = this.getColumnClass(col);

        if (formatted.type === 'status') {
            return `<td class="${colClass}"><span class="ai-status-badge ${this.statusBadgeClass(formatted.raw)}">${this.escapeHtml(formatted.value)}</span></td>`;
        }

        if (formatted.type === 'money') {
            return `<td class="${colClass} ai-col-numeric"><span class="ai-cell-money">${this.escapeHtml(formatted.value)}</span></td>`;
        }

        if (formatted.type === 'mono') {
            const full = this.escapeHtml(formatted.value);
            return `<td class="${colClass}"><span class="ai-cell-mono" title="${full}">${full}</span></td>`;
        }

        if (formatted.type === 'datetime') {
            return this.renderDatetimeCell(colClass, formatted.value);
        }

        if (formatted.type === 'id') {
            return `<td class="${colClass} ai-col-id">${this.escapeHtml(formatted.value)}</td>`;
        }

        return `<td class="${colClass}">${this.escapeHtml(formatted.value)}</td>`;
    }

    renderDatetimeCell(colClass, value) {
        const text = String(value ?? '');
        const match = text.match(/^(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2}(?::\d{2})?)$/);

        if (!match) {
            return `<td class="${colClass} ai-col-datetime">${this.escapeHtml(text)}</td>`;
        }

        return `<td class="${colClass} ai-col-datetime"><span class="ai-datetime"><span class="ai-datetime__date">${this.escapeHtml(match[1])}</span><span class="ai-datetime__time">${this.escapeHtml(match[2])}</span></span></td>`;
    }

    humanizeKey(key) {
        if (typeof AiFieldLabels !== 'undefined') {
            return AiFieldLabels.humanizeKey(key);
        }

        return key.replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
    }

    humanizeValue(key, value) {
        if (typeof AiFieldLabels !== 'undefined') {
            return AiFieldLabels.humanizeValue(key, value);
        }

        if (typeof value === 'boolean') {
            return value ? (typeof AiChatI18n !== 'undefined' ? AiChatI18n.t('common.yes') : 'Yes') : (typeof AiChatI18n !== 'undefined' ? AiChatI18n.t('common.no') : 'No');
        }

        if (value && typeof value === 'object') {
            if (Array.isArray(value)) {
                const parts = value.map((item) => {
                    if (item && typeof item === 'object' && typeof item.name === 'string') {
                        return item.name.trim();
                    }

                    return item == null ? '' : String(item).trim();
                }).filter(Boolean);

                if (parts.length > 0) {
                    return parts.join(', ');
                }
            } else if (typeof value.name === 'string' && value.name.trim() !== '') {
                return value.name.trim();
            } else if (value.id !== null && value.id !== undefined && String(value.id).trim() !== '') {
                return String(value.id).trim();
            }
        }

        return value;
    }
}

export { TableComponent };
