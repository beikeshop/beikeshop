import { BaseComponent } from './base-component';
import { AiChatI18n } from '../i18n';

class ConfirmationComponent extends BaseComponent {
    async render(data, meta = {}) {
        const t = (key, replacements = {}) => (
            typeof AiChatI18n !== 'undefined' ? AiChatI18n.t(`confirmation.${key}`, replacements) : key
        );
        const tc = (key, replacements = {}) => (
            typeof AiChatI18n !== 'undefined' ? AiChatI18n.t(`common.${key}`, replacements) : key
        );

        const message = data.message || data.confirmation_message || t('default_message');
        const ui = data.ui || {};

        let html = `<div class="message-confirmation">`;

        html += `<div class="confirmation-header">`;
        html += `<span class="confirmation-icon">`;
        html += `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`;
        html += `</span>`;
        html += `<div class="confirmation-title-group">`;
        html += `<h3>${this.escapeHtml(t('title'))}</h3>`;
        html += `<span class="confirmation-subtitle">${this.escapeHtml(t('subtitle'))}</span>`;
        html += `</div></div>`;

        html += `<div class="confirmation-body">`;
        html += `<p class="confirmation-message">${this.escapeHtml(message)}</p>`;

        if (ui.items?.length > 0) {
            html += `<div class="confirmation-details">`;
            for (const item of ui.items) {
                html += `<div class="detail-item"><span class="label">${this.escapeHtml(item.label || tc('field'))}</span><span class="value">${this.escapeHtml(String(item.value || ''))}</span></div>`;
            }
            html += `</div>`;
        }

        if (ui.risk) {
            html += `<div class="risk-warning">`;
            html += `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>`;
            html += `<span>${this.escapeHtml(ui.risk)}</span>`;
            html += `</div>`;
        }

        html += `</div>`;

        html += `<div class="confirmation-actions">`;
        html += `<button type="button" class="btn-confirm" data-confirmation-action="confirm">${this.escapeHtml(t('confirm_execute'))}</button>`;
        html += `<button type="button" class="btn-cancel" data-confirmation-action="cancel">${this.escapeHtml(tc('cancel'))}</button>`;
        html += `</div></div>`;

        return html;
    }
}

export { ConfirmationComponent };
