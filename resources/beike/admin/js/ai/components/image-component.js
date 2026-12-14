import { BaseComponent } from './base-component';

class ImageComponent extends BaseComponent {
    async render(data, meta = {}) {
        const url = data.url || data.image_url || '';
        const alt = data.alt || data.title || '';
        const thumbnail = data.thumbnail_url || data.thumbnail || url;

        if (!url) {
            return `<div class="message-error">${this.escapeHtml(this.t('empty.image_unavailable'))}</div>`;
        }

        const loadFailedLabel = this.escapeHtml(this.t('empty.image_load_failed')).replace(/'/g, '&#39;');

        return `
            <div class="message-image">
                <img src="${thumbnail}" alt="${this.escapeHtml(alt)}" loading="lazy"
                     onclick="this.src='${url}'"
                     onerror="this.classList.add('broken'); this.alt='${loadFailedLabel}'">
            </div>
        `;
    }
}

export { ImageComponent };
