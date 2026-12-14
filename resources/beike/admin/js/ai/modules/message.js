import { isSelfContainedAiMessageHtml } from '../message-html';
import { AiFieldLabels } from '../field-labels';
import { TableComponent } from '../components/table-component';

/**
 * AI Agent Widget 模块：message
 * 说明：由原 ai-agent-widget.js 拆分，保持行为不变。
 */

function createAiAgentMessageModule() {
    return {
// ===== 消息处理 =====
        normalizeMessageType(type) {
            const allowedTypes = ['text', 'richtext', 'image', 'card', 'table', 'confirmation', 'list'];
            return allowedTypes.includes(type) ? type : 'text';
        },

        isSequentialArray(value) {
            if (!Array.isArray(value) || value.length === 0) {
                return true;
            }

            return value.every((_, index) => Object.prototype.hasOwnProperty.call(value, index));
        },

        isBoundToolCardHtml(html) {
            if (typeof isSelfContainedAiMessageHtml === 'function') {
                return isSelfContainedAiMessageHtml(html);
            }

            if (typeof html !== 'string' || html.trim() === '') {
                return false;
            }

            const trimmed = html.trim();
            return trimmed.includes('ai-product-card')
                || trimmed.includes('ai-product-field')
                || trimmed.includes('ai-product-list')
                || trimmed.includes('ai-article-card')
                || trimmed.includes('ai-article-list');
        },

        resolveBoundMessageHtml(data, meta = {}) {
            if (!data || typeof data !== 'object' || Array.isArray(data)) {
                return null;
            }

            const binding = meta.render_binding || data._render_binding || data.render_binding;
            if (binding) {
                if (typeof data.html === 'string' && data.html.trim() !== '') {
                    return this.repairRichTextInHtml(data.html.trim());
                }
            }

            if (data._render_binding === true || data.render_binding === true) {
                if (typeof data.html === 'string' && data.html.trim() !== '') {
                    return this.repairRichTextInHtml(data.html.trim());
                }
            }

            if (typeof data.html === 'string' && data.html.trim() !== '') {
                const html = data.html.trim();
                if (this.isBoundToolCardHtml(html)) {
                    return this.repairRichTextInHtml(html);
                }
            }

            return null;
        },

        inferStructuredMessageType(data) {
            if (data === null || data === undefined) {
                return 'text';
            }

            if (Array.isArray(data)) {
                if (data.length === 0) {
                    return 'text';
                }

                return typeof data[0] === 'object' && data[0] !== null ? 'table' : 'list';
            }

            if (typeof data !== 'object') {
                return 'text';
            }

            if (data.confirmation_required === true) {
                return 'confirmation';
            }

            if (data.image_url || data.thumbnail_url || (data.url && !data.message && !data.title)) {
                return 'image';
            }

            if (Array.isArray(data.items) && data.items.length > 0) {
                const first = data.items[0];
                return typeof first === 'object' && first !== null ? 'table' : 'list';
            }

            if (this.isSequentialArray(data) && data.length > 0 && typeof data[0] === 'object' && data[0] !== null) {
                return 'table';
            }

            const keys = Object.keys(data).filter((key) => !String(key).startsWith('_'));
            if (keys.length === 0) {
                return 'text';
            }

            if (keys.length === 1 && (keys[0] === 'message' || keys[0] === 'text')) {
                return 'text';
            }

            return 'card';
        },

        renderStructuredMessage(data, typeHint = null, messageContext = null, meta = {}) {
            if (typeof data === 'string') {
                const trimmed = data.trim();
                if (trimmed === '') {
                    return '';
                }

                if (this.isTrustedRenderedHtml(trimmed) || this.isBoundToolCardHtml(trimmed)) {
                    return this.sanitizeHtmlByType(this.repairRichTextInHtml(trimmed), 'richtext');
                }

                if (trimmed.startsWith('{') || trimmed.startsWith('[')) {
                    try {
                        return this.renderStructuredMessage(JSON.parse(trimmed), typeHint, messageContext);
                    } catch (error) {
                        return this.sanitizeHtmlByType(this.renderMarkdownText(trimmed), 'text');
                    }
                }

                return this.sanitizeHtmlByType(this.renderMarkdownText(trimmed), 'text');
            }

            if (data === null || data === undefined) {
                return '';
            }

            const boundHtml = this.resolveBoundMessageHtml(data, meta);
            if (boundHtml) {
                return this.sanitizeHtmlByType(boundHtml, 'richtext');
            }

            if (typeof this.isFormHelperResultData === 'function' && this.isFormHelperResultData(data)) {
                return this.renderFormHelperResultCard(data);
            }

            if (typeof this.isMultiOptimizationResultData === 'function' && this.isMultiOptimizationResultData(data)) {
                return this.renderMultiOptimizationResultCard(data);
            }

            if (typeof this.isSelectionHelperResultData === 'function' && this.isSelectionHelperResultData(data)) {
                return this.renderSelectionHelperResultCard(data);
            }

            const envelopeHtml = this.renderToolResultEnvelope(data);
            if (envelopeHtml) {
                return this.sanitizeHtmlByType(envelopeHtml, 'richtext');
            }

            if (typeof data.html === 'string' && data.html.trim() !== '') {
                return this.sanitizeHtmlByType(this.repairRichTextInHtml(data.html.trim()), 'richtext');
            }

            const msgType = this.normalizeMessageType(typeHint || this.inferStructuredMessageType(data));

            switch (msgType) {
                case 'confirmation':
                    return this.applyConfirmationResolvedPresentation(
                        this.sanitizeHtmlByType(this.renderConfirmationBody(data), 'confirmation'),
                        messageContext
                    );
                case 'image':
                    return this.renderImage(data);
                case 'table':
                    return this.renderTable(Array.isArray(data) ? { items: data } : data);
                case 'list':
                    return this.renderList(Array.isArray(data) ? { items: data } : data);
                case 'text': {
                    const text = typeof data.message === 'string'
                        ? data.message
                        : (typeof data.text === 'string' ? data.text : '');
                    if (String(text).trim() !== '') {
                        return this.sanitizeHtmlByType(this.renderMarkdownText(text), 'text');
                    }
                    return this.renderCard(data);
                }
                case 'card':
                default:
                    return this.renderCard(data);
            }
        },

        isToolResultEnvelope(value) {
            if (!value || typeof value !== 'object' || Array.isArray(value)) {
                return false;
            }

            if (!Object.prototype.hasOwnProperty.call(value, 'success')) {
                return false;
            }

            const meta = value.meta;
            if (meta && typeof meta === 'object' && (meta.tool || meta.type || meta.category)) {
                return true;
            }

            return (
                Object.prototype.hasOwnProperty.call(value, 'message')
                || Object.prototype.hasOwnProperty.call(value, 'error')
                || Object.prototype.hasOwnProperty.call(value, 'code')
            ) && Object.prototype.hasOwnProperty.call(value, 'data');
        },

        parseToolResultEnvelope(value) {
            if (this.isToolResultEnvelope(value)) {
                return value;
            }

            if (typeof value !== 'string') {
                return null;
            }

            const trimmed = value.trim();
            if (!trimmed.startsWith('{') && !trimmed.startsWith('[')) {
                return null;
            }

            try {
                const parsed = JSON.parse(trimmed);
                return this.isToolResultEnvelope(parsed) ? parsed : null;
            } catch (error) {
                return null;
            }
        },

        resolveToolResultText(value, fallback = null) {
            const resolvedFallback = fallback || this.t('errors.operation_failed');
            const envelope = this.parseToolResultEnvelope(value);
            if (!envelope) {
                return null;
            }

            const message = String(envelope.message || envelope.error || '').trim();
            if (message !== '') {
                return message;
            }

            if (envelope.success === false) {
                return resolvedFallback;
            }

            return null;
        },

        renderToolResultNotice(text, isError = false) {
            const safeText = this.escapeHtml(String(text || '').trim());
            if (!safeText) {
                return '';
            }

            const toneClass = isError ? ' ai-tool-result-notice--error' : ' ai-tool-result-notice--info';

            return `<div class="ai-tool-result-notice${toneClass}" role="status">
                <div class="ai-tool-result-notice__icon" aria-hidden="true">${isError ? '!' : 'i'}</div>
                <div class="ai-tool-result-notice__text">${safeText}</div>
            </div>`;
        },

        renderToolResultEnvelope(value) {
            const envelope = this.parseToolResultEnvelope(value);
            if (!envelope) {
                return null;
            }

            const text = this.resolveToolResultText(envelope);
            if (!text) {
                return null;
            }

            return this.renderToolResultNotice(text, envelope.success === false);
        },

        coerceAssistantMessageContent(content) {
            if (content === null || content === undefined) {
                return content;
            }

            const envelopeHtml = this.renderToolResultEnvelope(content);
            if (envelopeHtml) {
                return {
                    content: envelopeHtml,
                    type: 'richtext',
                };
            }

            if (typeof content === 'string') {
                const trimmed = content.trim();
                if ((trimmed.startsWith('{') || trimmed.startsWith('[')) && trimmed.includes('"success"')) {
                    try {
                        const parsed = JSON.parse(trimmed);
                        const html = this.renderToolResultEnvelope(parsed);
                        if (html) {
                            return {
                                content: html,
                                type: 'richtext',
                            };
                        }

                        if (parsed.success !== false && parsed.data !== null && parsed.data !== undefined && typeof parsed.data === 'object') {
                            const meta = parsed.meta && typeof parsed.meta === 'object' ? parsed.meta : {};
                            const typeHint = meta.type || this.inferStructuredMessageType(parsed.data);
                            const structuredHtml = this.renderStructuredMessage(parsed.data, typeHint, null, meta);
                            if (structuredHtml && String(structuredHtml).trim() !== '') {
                                return {
                                    content: structuredHtml,
                                    type: 'richtext',
                                };
                            }
                        }

                        const text = this.resolveToolResultText(parsed);
                        if (text) {
                            return text;
                        }
                    } catch (error) {
                        // keep original string
                    }
                }
            }

            return content;
        },

        applyCoercedAssistantContent(message, content) {
            const coerced = this.coerceAssistantMessageContent(content);
            if (coerced && typeof coerced === 'object' && coerced.content !== undefined) {
                message.content = coerced.content;
                if (coerced.type) {
                    message.type = coerced.type;
                }
                return message;
            }

            message.content = coerced;
            if (typeof coerced === 'string' && coerced.includes('ai-tool-result-notice')) {
                message.type = 'richtext';
            }

            return message;
        },

        getMessageTemplate(msg) {
            if (!msg || typeof msg !== 'object') {
                return 'text';
            }

            if (typeof msg.content === 'string' && this.isConfirmationRenderedHtml(msg.content)) {
                return 'confirmation';
            }

            if (this.isConfirmationPending(msg)) {
                return 'confirmation';
            }

            if (typeof msg.content === 'string' && (
                this.isTrustedRenderedHtml(msg.content)
                || this.isInlineRichTextFragment(msg.content)
                || msg.content.includes('ai-tool-result-notice')
            )) {
                return 'richtext';
            }

            if (typeof msg.type === 'string' && msg.type.trim() !== '') {
                return this.normalizeMessageType(msg.type.trim());
            }

            if (msg.confirmationRequired) {
                return 'confirmation';
            }

            return this.normalizeMessageType(this.inferTypeFromContent(msg.content));
        },

        renderContent(content, type, messageContext = null) {
            if (!content) {
                return '';
            }

            const toolResultHtml = this.renderToolResultEnvelope(content);
            if (toolResultHtml) {
                return this.sanitizeHtmlByType(toolResultHtml, 'richtext');
            }

            if (typeof content === 'string' && this.isTrustedRenderedHtml(content)) {
                // 历史消息回填时，content 可能是“已渲染 HTML”。
                // 这里仍需二次清洗，避免 style/script 等标签污染整个抽屉或页面样式。
                const sanitizeType = this.isConfirmationRenderedHtml(content) ? 'confirmation' : 'richtext';
                let html = this.sanitizeHtmlByType(this.repairRichTextInHtml(content), sanitizeType);
                if (sanitizeType === 'confirmation') {
                    html = this.applyConfirmationResolvedPresentation(html, messageContext);
                }
                return html;
            }

            // 通用读辅助优先渲染：避免被 table/card 默认分支吞掉，回退到旧展示逻辑
            if (typeof content === 'object' && content !== null && this.isFormHelperResultData(content)) {
                return this.renderFormHelperResultCard(content);
            }

            if (typeof content === 'object' && content !== null && typeof this.isMultiOptimizationResultData === 'function' && this.isMultiOptimizationResultData(content)) {
                return this.renderMultiOptimizationResultCard(content);
            }

            if (typeof content === 'object' && content !== null && this.isSelectionHelperResultData(content)) {
                return this.renderSelectionHelperResultCard(content);
            }

            if (typeof content === 'object' && content !== null) {
                const messageMeta = messageContext && typeof messageContext === 'object'
                    ? (messageContext.meta || {})
                    : {};
                return this.renderStructuredMessage(content, type, messageContext, messageMeta);
            }

            const msgType = this.normalizeMessageType(type || this.inferTypeFromContent(content));

            switch (msgType) {
                case 'richtext':
                    if (typeof content === 'string') {
                        return this.sanitizeHtmlByType(this.repairRichTextInHtml(content), 'richtext');
                    }
                    if (typeof content === 'object' && content !== null) {
                        if (typeof content.html === 'string' && content.html.trim() !== '') {
                            return this.sanitizeHtmlByType(this.repairRichTextInHtml(content.html), 'richtext');
                        }
                        if (typeof content.message === 'string' && content.message.trim() !== '') {
                            return this.sanitizeHtmlByType(this.repairRichTextInHtml(content.message), 'richtext');
                        }
                    }
                    return '';
                case 'card':
                    // 优先使用 html 字段（后端已渲染的完整卡片）
                    if (typeof content === 'object' && content !== null && typeof content.html === 'string' && content.html.trim() !== '') {
                        return this.sanitizeHtmlByType(this.repairRichTextInHtml(content.html), 'richtext');
                    }
                    if (typeof content === 'string' && /<[a-z][\s\S]*>/i.test(content.trim())) {
                        return this.sanitizeHtmlByType(this.repairRichTextInHtml(content), 'richtext');
                    }
                    return this.renderCard(typeof content === 'object' ? content : { message: String(content) });
                case 'table':
                    return this.renderTable(typeof content === 'object' ? content : { items: [] });
                case 'image':
                    return this.renderImage(typeof content === 'object' ? content : { url: String(content) });
                case 'confirmation':
                    if (typeof content === 'string') {
                        const trimmed = content.trim();
                        const looksLikeConfirmationHtml = this.isConfirmationRenderedHtml(trimmed);
                        if (looksLikeConfirmationHtml) {
                            const html = this.sanitizeHtmlByType(this.repairRichTextInHtml(trimmed), 'confirmation');
                            return this.applyConfirmationResolvedPresentation(html, messageContext);
                        }
                    }
                    return this.applyConfirmationResolvedPresentation(
                        this.sanitizeHtmlByType(this.renderConfirmationBody(content), 'confirmation'),
                        messageContext
                    );
                case 'list':
                    return this.renderList(typeof content === 'object' ? content : { items: [] });
                case 'text':
                default:
                    if (typeof content === 'string') {
                        return this.sanitizeHtmlByType(this.renderMarkdownText(content), 'text');
                    }
                    return '';
            }
        },

        renderConfirmationBody(content) {
            if (typeof content === 'string') {
                return `${this.renderMarkdownText(content)}`;
            }

            if (!content || typeof content !== 'object') {
                return '';
            }

            const summary = typeof content.message === 'string' ? content.message : '';
            const ui = content.ui && typeof content.ui === 'object' ? content.ui : {};
            const items = Array.isArray(ui.items) ? ui.items : [];
            const risk = typeof ui.risk === 'string' ? ui.risk : '';

            let bodyHtml = summary ? `<p class="confirmation-message">${this.escapeHtml(summary)}</p>` : '';

            if (items.length > 0) {
                bodyHtml += '<div class="confirmation-details">';
                items.forEach((item) => {
                    const label = this.escapeHtml(String(item?.label ?? this.t('common.field')));
                    const value = this.escapeHtml(String(item?.value ?? ''));
                    bodyHtml += `<div class="detail-item"><span class="label">${label}</span><span class="value">${value}</span></div>`;
                });
                bodyHtml += '</div>';
            }

            if (risk) {
                bodyHtml += `<div class="risk-warning"><span>${this.escapeHtml(risk)}</span></div>`;
            }

            return `<div class="message-confirmation">
                <div class="confirmation-body">${bodyHtml}</div>
                <div class="confirmation-actions">
                    <button type="button" class="btn-confirm" data-confirmation-action="confirm">${this.escapeHtml(this.t('confirmation.confirm_execute'))}</button>
                    <button type="button" class="btn-cancel" data-confirmation-action="cancel">${this.escapeHtml(this.t('common.cancel'))}</button>
                </div>
            </div>`;
        },

        isConfirmationRenderedHtml(content) {
            if (typeof content !== 'string') {
                return false;
            }

            const trimmed = content.trim();
            if (!trimmed) {
                return false;
            }

            // form_helper / human-in-loop reuse confirmation-actions for button styling only
            if (trimmed.includes('ai-form-helper-result') || trimmed.includes('ai-human-loop-result')) {
                return false;
            }

            return /message-confirmation|confirmation-body/i.test(trimmed);
        },

        applyConfirmationResolvedPresentation(html, messageContext = null) {
            if (!html || typeof html !== 'string' || !messageContext?.confirmationResolved) {
                return html;
            }

            if (typeof document === 'undefined') {
                return html;
            }

            const wrapper = document.createElement('div');
            wrapper.innerHTML = html;
            wrapper.querySelectorAll('.confirmation-actions').forEach((actions) => {
                actions.remove();
            });

            return wrapper.innerHTML;
        },

        /**
         * 修复 HTML 卡片中被错误转义的富文本内容
         *
         * 商品描述等字段是 TinyMCE 生成的 HTML 富文本，
         * 但工具层用 htmlspecialchars() 转义后输出，导致 <table> <img> 等标签变成文本。
         * 此方法检测并反转义这些内容，使其能被 x-html 正确渲染。
         */
        repairRichTextInHtml(html) {
            if (!html || typeof html !== 'string') {
                return html || '';
            }

            let repaired = html;

            // 先处理双重转义（例如 &amp;lt;div&amp;gt;）
            for (let i = 0; i < 2; i += 1) {
                repaired = repaired
                    .replace(/&amp;lt;/gi, '&lt;')
                    .replace(/&amp;gt;/gi, '&gt;')
                    .replace(/&amp;quot;/gi, '&quot;')
                    .replace(/&amp;#0?39;/gi, '&#039;')
                    .replace(/&amp;amp;/gi, '&amp;');
            }

            // 检测是否包含被转义的 HTML 标签（富文本特征）
            const hasEscapedHtml = /&lt;(table|img|p|div|ul|ol|span|a|strong|em|h[1-6])/i.test(repaired);

            if (!hasEscapedHtml) {
                return repaired;
            }

            // 第一步：反转义 HTML 标签（&lt; &gt; → < >）
            repaired = repaired
                .replace(/&lt;(\/?)(table|thead|tbody|tfoot|tr|th|td|img|p|div|span|a|ul|ol|li|strong|em|b|i|u|s|br|hr|h[1-6]|blockquote|pre|code|sub|sup|dl|dt|dd|figure|figcaption|section|article|aside|nav|header|footer|main|style|label|input|select|option|textarea|form|button|iframe|embed|object|video|audio|source|canvas|svg|path|circle|rect|line|polyline|polygon|text|g|defs|use|symbol|tspan|clipPath|mask|pattern|linearGradient|radialGradient|stop|filter|feGaussianBlur|feColorMatrix|feMerge|feMergeNode|image)([\s\S]*?)&gt;/gi,
                    (match, slash, tag, attrs) => `<${slash}${tag}${attrs}>`);

            // 第二步：反转义 HTML 实体（属性值中的 &amp; &quot; 等）
            repaired = repaired
                .replace(/&amp;/g, '&')
                .replace(/&quot;/g, '"')
                .replace(/&#039;/g, "'")
                .replace(/&nbsp;/g, ' ');

            // 第三步：过滤危险属性（保留列表翻页 onclick）
            repaired = repaired
                .replace(/\s+on\w+\s*=\s*["'][^"']*["']/gi, (match) => (
                    /handleListPaginationAction/.test(match) ? match : ''
                ))
                .replace(/\s+href\s*=\s*["']javascript:[^"']*["']/gi, '');  // 移除 javascript: 协议

            // 第四步：为描述中的 img 添加懒加载和错误 fallback（但保留原有的 ai-product-card__image 等类名）
            repaired = repaired.replace(
                /<img\s+([^>]*?)src=["']([^"']+)["']([^>]*?)>/gi,
                (match, before, src, after) => {
                    // 如果已经有 loading 属性，跳过
                    if (before.includes('loading=') || after.includes('loading=')) {
                        return match;
                    }
                    // 如果已经有特定的卡片图片类（如 ai-product-card__image），保留原有类名，只添加 loading
                    const needsNoReferrer = /alicdn\.com|tbcdn\.cn|1688\.com/i.test(src) && !/gview\.alicdn\.com/i.test(src);
                    const referrerAttr = needsNoReferrer ? ' referrerpolicy="no-referrer"' : '';
                    if (before.includes('ai-product-card__image') || after.includes('ai-product-card__image')) {
                        return `<img ${before}src="${src}"${after} loading="lazy"${referrerAttr} onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">`;
                    }
                    return `<img ${before}src="${src}"${after} loading="lazy"${referrerAttr} class="ai-description-image" onerror="this.onerror=null;this.style.display='none';">`;
                }
            );

            return repaired;
        },

        /**
         * 修复被 HTML 清洗器误删 button 标签后，footer 里只剩「上一页/下一页」纯文本的情况。
         */
        repairListPaginationHtml(html) {
            if (!html || typeof html !== 'string') {
                return '';
            }

            if (!html.includes('ai-article-list') && !html.includes('ai-product-list')) {
                return html;
            }

            const template = document.createElement('template');
            template.innerHTML = html;

            const createPageControl = (btnClass, page, label) => {
                const control = document.createElement('button');
                control.type = 'button';
                control.className = btnClass;
                control.setAttribute('data-page', String(page));
                control.textContent = label;
                control.setAttribute(
                    'onclick',
                    'if(window.aiAgentDrawerInstance){window.aiAgentDrawerInstance.handleListPaginationAction(this);}return false;'
                );
                return control;
            };

            const repairFooter = (footer, btnClass, pageClass) => {
                if (!footer) {
                    return;
                }

                const hasWorkingPager = Array.from(footer.querySelectorAll(`.${btnClass}`)).some((btn) => {
                    const page = Number.parseInt(String(btn.getAttribute('data-page') || ''), 10);
                    return Number.isInteger(page) && page > 0;
                });
                if (hasWorkingPager) {
                    return;
                }

                footer.querySelectorAll(`.${btnClass}`).forEach((btn) => btn.remove());

                const pageSpan = footer.querySelector(`.${pageClass}`);
                const pageText = pageSpan?.textContent || '';
                const match = pageText.match(/(\d+)\s*[/／]\s*(\d+)/);
                const currentPage = match ? Number.parseInt(match[1], 10) : 0;
                const lastPage = match ? Number.parseInt(match[2], 10) : 0;

                if (!Number.isInteger(currentPage) || !Number.isInteger(lastPage) || lastPage <= 1) {
                    return;
                }

                let prevLabel = '';
                let nextLabel = '';
                Array.from(footer.childNodes).forEach((node) => {
                    if (node.nodeType !== Node.TEXT_NODE) {
                        return;
                    }

                    const text = (node.textContent || '').trim();
                    if (text === '') {
                        node.remove();
                        return;
                    }

                    if (/上一页|上一頁|prev/i.test(text)) {
                        prevLabel = text;
                    } else if (/下一页|下一頁|next/i.test(text)) {
                        nextLabel = text;
                    }

                    node.remove();
                });

                if (prevLabel === '') {
                    prevLabel = '上一页';
                }
                if (nextLabel === '') {
                    nextLabel = '下一页';
                }

                if (currentPage > 1) {
                    footer.appendChild(createPageControl(btnClass, currentPage - 1, prevLabel));
                }
                if (currentPage < lastPage) {
                    footer.appendChild(createPageControl(btnClass, currentPage + 1, nextLabel));
                }
            };

            template.content.querySelectorAll('.ai-article-list-footer').forEach((footer) => {
                repairFooter(footer, 'ai-article-list-btn', 'ai-article-list-page');
            });
            template.content.querySelectorAll('.ai-product-list-footer').forEach((footer) => {
                repairFooter(footer, 'ai-product-list-btn', 'ai-product-list-page');
            });

            return template.innerHTML;
        },

        sanitizeHtmlByType(html, type = 'markdown') {
            if (!html || typeof html !== 'string') {
                return '';
            }

            const template = document.createElement('template');
            template.innerHTML = html;

            const allowHumanInLoopForm = type === 'richtext'
                && (html.includes('ai-human-loop-result') || html.includes('ai-form-helper-result'));
            const allowListCardHtml = type === 'richtext'
                && (html.includes('ai-article-list') || html.includes('ai-article-card') || html.includes('ai-product-list'));
            const allowInteractiveButtons = type === 'richtext'
                && (html.includes('ai-optimization-result') || html.includes('ai-human-loop-result') || html.includes('ai-form-helper-result') || html.includes('message-confirmation') || allowListCardHtml);
            const allowFormHelperSvg = type === 'richtext' && html.includes('ai-form-helper-result');
            const allowArticleCardSvg = type === 'richtext'
                && (html.includes('ai-article-card') || html.includes('ai-article-list'));
            const richTextTags = ['A', 'P', 'BR', 'DIV', 'SPAN', 'UL', 'OL', 'LI', 'STRONG', 'EM', 'B', 'I', 'U', 'S', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'BLOCKQUOTE', 'PRE', 'CODE', 'TABLE', 'THEAD', 'TBODY', 'TR', 'TH', 'TD', 'IMG'];
            if (allowInteractiveButtons) {
                richTextTags.push('BUTTON');
            }
            if (allowFormHelperSvg || allowArticleCardSvg) {
                richTextTags.push('SVG', 'PATH', 'POLYLINE', 'LINE');
            }
            if (allowListCardHtml) {
                richTextTags.push('ARTICLE', 'TIME');
            }
            if (allowHumanInLoopForm) {
                richTextTags.push('LABEL', 'INPUT', 'TEXTAREA', 'P');
            }

            const allowedTagsByType = {
                richtext: new Set(richTextTags),
                markdown: new Set(['A', 'P', 'BR', 'DIV', 'SPAN', 'UL', 'OL', 'LI', 'STRONG', 'EM', 'B', 'I', 'U', 'S', 'PRE', 'CODE', 'BLOCKQUOTE']),
                confirmation: new Set([
                    'P', 'DIV', 'SPAN', 'STRONG', 'EM', 'B', 'I', 'BR', 'BUTTON', 'H3',
                    'SVG', 'PATH', 'LINE', 'CIRCLE', 'DL', 'DT', 'DD',
                ]),
            };

            const allowedAttrs = new Set([
                'class', 'href', 'src', 'alt', 'title', 'target', 'rel', 'width', 'height', 'loading', 'referrerpolicy',
                'type', 'role', 'aria-hidden',
                'data-product-id', 'data-apply-field', 'data-optimized', 'data-confirmation-action', 'data-preview-src',
                'data-human-in-loop-action', 'data-human-in-loop-tool', 'data-human-in-loop-value-key',
                'data-human-in-loop-field', 'data-human-in-loop-arguments', 'data-human-in-loop-product-id',
                'data-human-in-loop-candidates', 'data-human-in-loop-original', 'data-human-in-loop-submitting',
                'data-human-in-loop-resolved',
                'data-form-helper-action', 'data-form-helper-tool', 'data-form-helper-submitting', 'data-form-field',
                'data-page', 'data-list-tool', 'data-list-query', 'data-list-loading', 'data-article-id',
                'id', 'for', 'aria-required', 'aria-hidden', 'aria-label', 'aria-busy', 'datetime', 'xmlns', 'inputmode', 'viewBox', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'fill', 'x1', 'y1', 'x2', 'y2', 'points', 'd',
                'name', 'value', 'checked', 'placeholder', 'rows', 'disabled', 'for', 'min', 'step',
            ]);
            const allowedTags = allowedTagsByType[type] || allowedTagsByType.markdown;

            const walk = (node) => {
                if (node.nodeType !== Node.ELEMENT_NODE) {
                    Array.from(node.childNodes || []).forEach(walk);
                    return;
                }

                const tagName = node.tagName.toUpperCase();
                if (!allowedTags.has(tagName)) {
                    const removableTags = new Set(['STYLE', 'SCRIPT', 'NOSCRIPT', 'TEMPLATE', 'LINK', 'META', 'HEAD', 'TITLE']);
                    if (removableTags.has(tagName)) {
                        node.parentNode?.removeChild(node);
                        return;
                    }

                    while (node.firstChild) {
                        node.parentNode?.insertBefore(node.firstChild, node);
                    }
                    node.parentNode?.removeChild(node);
                    return;
                }

                Array.from(node.attributes).forEach((attr) => {
                    const name = attr.name.toLowerCase();
                    const value = attr.value || '';

                    if (name.startsWith('on')) {
                        const keepListPaginationHandler = allowListCardHtml
                            && name === 'onclick'
                            && /handleListPaginationAction/.test(value);
                        if (!keepListPaginationHandler) {
                            node.removeAttribute(attr.name);
                        }
                        return;
                    }

                    if (!allowedAttrs.has(name)) {
                        node.removeAttribute(attr.name);
                        return;
                    }

                    if ((name === 'href' || name === 'src') && /^\s*javascript:/i.test(value)) {
                        node.removeAttribute(attr.name);
                    }
                });

                if (type === 'confirmation' && tagName === 'BUTTON') {
                    const hasAction = node.hasAttribute('data-confirmation-action');
                    if (!hasAction) {
                        if (node.classList?.contains('btn-confirm')) {
                            node.setAttribute('data-confirmation-action', 'confirm');
                        } else if (node.classList?.contains('btn-cancel')) {
                            node.setAttribute('data-confirmation-action', 'cancel');
                        }
                    }
                    node.setAttribute('type', 'button');
                }

                if (allowHumanInLoopForm && tagName === 'BUTTON') {
                    const hasFormHelperAction = node.hasAttribute('data-form-helper-action');
                    const hasHumanInLoopAction = node.hasAttribute('data-human-in-loop-action');
                    if (!hasFormHelperAction && !hasHumanInLoopAction) {
                        if (node.classList?.contains('btn-confirm')) {
                            node.setAttribute('data-human-in-loop-action', 'confirm');
                        } else if (node.classList?.contains('btn-cancel')) {
                            node.setAttribute('data-human-in-loop-action', 'cancel');
                        }
                    }
                    node.setAttribute('type', 'button');
                }

                if (allowListCardHtml && tagName === 'BUTTON') {
                    node.setAttribute('type', 'button');
                }

                if (tagName === 'A') {
                    const isListPager = node.classList?.contains('ai-article-list-btn')
                        || node.classList?.contains('ai-product-list-btn');
                    node.setAttribute('rel', 'noopener noreferrer');
                    if (!isListPager && !node.getAttribute('target')) {
                        node.setAttribute('target', '_blank');
                    }
                }

                Array.from(node.childNodes || []).forEach(walk);
            };

            Array.from(template.content.childNodes).forEach(walk);

            let sanitized = template.innerHTML;
            if (type === 'richtext' && (html.includes('ai-article-list') || html.includes('ai-product-list'))) {
                sanitized = this.repairListPaginationHtml(sanitized);
            }

            return sanitized;
        },

        renderMarkdownText(text) {
            if (!text || typeof text !== 'string') {
                return '';
            }

            if (this.isTrustedRenderedHtml(text)) {
                return text.trim();
            }

            const normalizedRawText = text.trim();
            if (
                (normalizedRawText.startsWith('{') || normalizedRawText.startsWith('['))
                && normalizedRawText.includes('"success"')
            ) {
                const coerced = this.coerceAssistantMessageContent(normalizedRawText);
                if (coerced && typeof coerced === 'object' && coerced.content !== undefined) {
                    return String(coerced.content);
                }
            }

            if (this.shouldRenderAsRichtext(normalizedRawText)) {
                return this.repairRichTextInHtml(normalizedRawText);
            }

            // 统一渲染层规则：仅当 markdown 明确使用 ```html 代码块时，才转为富文本渲染
            const htmlBlocks = [];
            const protectedText = text.replace(/```html\s*\n?([\s\S]*?)```/gi, (match, htmlCode) => {
                const marker = `__AI_HTML_BLOCK_${htmlBlocks.length}__`;
                htmlBlocks.push(`<div class="ai-inline-html-block">${this.repairRichTextInHtml(String(htmlCode || '').trim())}</div>`);
                return marker;
            });

            // 首先转义 HTML 标签，防止 XSS 攻击
            let escaped = protectedText
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');

            // 处理代码块（```）
            escaped = escaped.replace(/```(\w*)\n?([\s\S]*?)```/g, '<pre><code>$2</code></pre>');

            // 按双换行分段
            const paragraphs = escaped.split(/\n{2,}/);
            const rendered = paragraphs.map(para => {
                const trimmed = para.trim();
                if (!trimmed) return '';
                // 代码块直接返回
                if (trimmed.startsWith('<pre>')) return trimmed;

                const lines = trimmed.split('\n');
                let html = '<p>';
                let inList = false;

                for (const line of lines) {
                    const t = line.trim();
                    if (!t) continue;

                    // 无序列表
                    if (/^[-*]\s/.test(t)) {
                        if (!inList) { html = html.replace(/<p>$/, '<ul>'); inList = true; }
                        html += '<li>' + this.renderInline(t.replace(/^[-*]\s/, '')) + '</li>';
                    }
                    // 有序列表
                    else if (/^\d+\.\s/.test(t)) {
                        if (!html.includes('<ol>')) { html = html.replace(/<p>$/, '<ol>'); }
                        html += '<li>' + this.renderInline(t.replace(/^\d+\.\s/, '')) + '</li>';
                    }
                    else {
                        if (inList) { html += '</ul>'; inList = false; }
                        html += this.renderInline(t) + '<br>';
                    }
                }

                if (inList) html += '</ul></p>';
                else html = html.replace(/<br>$/, '') + '</p>';
                return html;
            }).join('');

            // 清理空段落
            let finalHtml = rendered.replace(/<p><\/p>/g, '');
            htmlBlocks.forEach((blockHtml, index) => {
                const marker = `__AI_HTML_BLOCK_${index}__`;
                finalHtml = finalHtml.split(marker).join(blockHtml);
            });

            return finalHtml;
        },

        shouldRenderAsRichtext(text) {
            if (!text || typeof text !== 'string') {
                return false;
            }

            if (/<\s*(table|img|div|p|ul|ol|li|h[1-6]|blockquote|figure)\b/i.test(text)) {
                return true;
            }

            if (/&lt;\s*(table|img|div|p|ul|ol|li|h[1-6]|blockquote|figure)\b/i.test(text)) {
                return true;
            }

            return false;
        },

        renderCard(cardData) {
            if (!cardData || typeof cardData !== 'object') {
                return '';
            }

            const title = cardData.title || cardData.name || cardData.product_name || '';
            const excludeKeys = ['_type', 'title', 'name', 'summary', 'html', 'message'];

            let html = '<div class="ai-card">';

            if (title) {
                html += `<div class="ai-card-header"><h3>${this.escapeHtml(title)}</h3></div>`;
            }

            html += '<div class="ai-card-body">';

            for (const [key, value] of Object.entries(cardData)) {
                if (excludeKeys.includes(key) || key.startsWith('_')) continue;

                const label = this.humanizeKey(key);
                const renderedValue = this.renderCardValue(key, value);

                html += `<div class="ai-card-field">
                    <span class="ai-card-field-label">${this.escapeHtml(label)}</span>
                    <span class="ai-card-field-value">${renderedValue}</span>
                </div>`;
            }

            html += '</div></div>';

            return html;
        },

        renderCardValue(key, value) {
            if (value === null || value === undefined) {
                return '<span class="ai-card-empty">-</span>';
            }

            if (typeof value === 'string') {
                const displayValue = this.humanizeFieldValue(key, value);
                if (/<[a-z][\s\S]*>/i.test(displayValue)) {
                    return displayValue;
                }
                return this.escapeHtml(displayValue);
            }

            if (typeof value === 'number' || typeof value === 'boolean') {
                return this.escapeHtml(String(this.humanizeFieldValue(key, value)));
            }

            if (Array.isArray(value)) {
                const items = value.map(item => `<li>${this.renderCardValue('', item)}</li>`).join('');
                return `<ul>${items}</ul>`;
            }

            if (typeof value === 'object') {
                const entries = Object.entries(value).filter(([entryKey]) => !String(entryKey).startsWith('_'));
                if (entries.length === 0) {
                    return '<span class="ai-card-empty">-</span>';
                }

                return `<div class="ai-card-nested">${entries.map(([entryKey, nestedValue]) => {
                    const label = this.humanizeKey(entryKey);
                    return `<div class="ai-card-field">
                        <span class="ai-card-field-label">${this.escapeHtml(label)}</span>
                        <span class="ai-card-field-value">${this.renderCardValue(entryKey, nestedValue)}</span>
                    </div>`;
                }).join('')}</div>`;
            }

            return this.escapeHtml(String(this.humanizeFieldValue(key, value)));
        },

        humanizeFieldValue(key, value) {
            if (typeof AiFieldLabels !== 'undefined') {
                return AiFieldLabels.humanizeValue(key, value);
            }

            if (typeof value === 'boolean') {
                return value ? this.t('common.yes') : this.t('common.no');
            }

            return value;
        },

        renderTable(tableData) {
            if (!tableData || typeof tableData !== 'object') {
                return '';
            }

            const items = tableData.items || [];

            if (!Array.isArray(items) || items.length === 0) {
                return `<div class="message-empty">${this.escapeHtml(this.t('common.no_data'))}</div>`;
            }

            if (typeof TableComponent !== 'undefined') {
                return new TableComponent(null).render(tableData);
            }

            const columns = Object.keys(items[0]);

            let html = '<div class="message-table"><div class="table-wrapper"><table>';
            html += '<thead><tr>';
            for (const col of columns) {
                html += `<th scope="col">${this.escapeHtml(this.humanizeKey(col))}</th>`;
            }
            html += '</tr></thead><tbody>';

            for (const row of items) {
                html += '<tr>';
                for (const col of columns) {
                    const value = row[col] !== undefined && row[col] !== null ? row[col] : '-';
                    const cellHtml = typeof value === 'object'
                        ? this.renderCardValue(value)
                        : this.escapeHtml(String(value));
                    html += `<td>${cellHtml}</td>`;
                }
                html += '</tr>';
            }

            html += '</tbody></table></div></div>';

            return html;
        },

        renderList(listData) {
            if (!listData || typeof listData !== 'object') {
                return '';
            }

            const items = listData.items || [];

            if (!Array.isArray(items) || items.length === 0) {
                return `<div class="ai-list-empty">${this.escapeHtml(this.t('common.no_data'))}</div>`;
            }

            let html = '<div class="ai-list"><ul>';

            for (const item of items) {
                if (typeof item === 'object' && item !== null && !Array.isArray(item)) {
                    html += '<li><dl>';
                    for (const [key, value] of Object.entries(item)) {
                        const label = this.humanizeKey(key);
                        html += `<div class="ai-list-item-row">
                            <dt class="ai-list-item-label">${this.escapeHtml(label)}</dt>
                            <dd class="ai-list-item-value">${this.escapeHtml(String(value ?? ''))}</dd>
                        </div>`;
                    }
                    html += '</dl></li>';
                } else {
                    html += `<li>${this.escapeHtml(String(item))}</li>`;
                }
            }

            html += '</ul></div>';

            return html;
        },

        renderImage(imageData) {
            if (!imageData || typeof imageData !== 'object') {
                return '';
            }
            const url = imageData.url || '';
            const alt = imageData.alt || '';
            const thumbnailUrl = imageData.thumbnail_url || url;
            const width = imageData.width || 0;
            const height = imageData.height || 0;

            if (!url) {
                return `<div class="ai-image-error">${this.escapeHtml(this.t('empty.image_unavailable'))}</div>`;
            }

            const sizeAttrs = (width && height) ? ` width="${width}" height="${height}"` : '';

            const loadFailedLabel = this.t('empty.image_load_failed');
            const safeAlt = loadFailedLabel.replace(/'/g, "\\'");
            const placeholder = this.brokenImageDataUrl(loadFailedLabel);

            return `<div class="ai-image-wrapper">
                <img src="${thumbnailUrl}" alt="${alt}" class="ai-image" loading="lazy"${sizeAttrs}
                     onerror="this.onerror=null;this.classList.add('ai-image-broken');this.alt='${safeAlt}';this.src='${placeholder}'"
                     onclick="if(this.src!=='${url.replace(/'/g, "\\'")}'){this.src='${url.replace(/'/g, "\\'")}';this.classList.remove('ai-image-broken');}">
            </div>`;
        },

        brokenImageDataUrl(label) {
            const safeLabel = String(label || '').replace(/[<>&"']/g, '');
            const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="200" height="120"><rect fill="#f5f5f5" width="200" height="120"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#999" font-size="14">${safeLabel}</text></svg>`;

            return `data:image/svg+xml,${encodeURIComponent(svg)}`;
        },

        messageIncludesAny(message, keys) {
            if (typeof message !== 'string' || message.trim() === '') {
                return false;
            }

            const fragments = keys.flatMap((key) => {
                const translated = this.t(key);
                const legacyMap = {
                    'errors.confirmation_pending_snippet': ['当前有待确认的写操作'],
                    'errors.confirmation_not_found_snippet': ['未找到有效的确认操作'],
                    'errors.confirmation_expired_snippet': ['确认操作已过期'],
                    'errors.confirmation_retry_snippet': ['请重新发起请求'],
                };

                return [translated, ...(legacyMap[key] || [])];
            });

            return fragments.some((fragment) => fragment && message.includes(fragment));
        },

        isConfirmationResolvedMessage(message) {
            if (typeof message !== 'string') {
                return false;
            }

            const prefixes = [
                this.t('common.confirmed'),
                this.t('common.cancelled'),
                '已确认',
                '已取消',
            ];

            return prefixes.some((prefix) => prefix && message.startsWith(prefix));
        },

        formatStructuredDataAsMarkdown(data) {
            if (Array.isArray(data)) {
                return data.map(item => `- ${typeof item === 'object' && item !== null ? this.formatNestedValue(item) : item}`).join('\n');
            }

            if (typeof data !== 'object' || data === null) {
                return String(data);
            }

            const humanize = (key) => {
                if (typeof AiFieldLabels !== 'undefined') {
                    return AiFieldLabels.humanizeKey(key);
                }

                return String(key || '').replace(/[_-]/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
            };

            const formatValue = (key, value) => {
                if (typeof AiFieldLabels !== 'undefined') {
                    return AiFieldLabels.humanizeValue(key, value);
                }

                if (typeof value === 'boolean') {
                    return value ? this.t('common.yes') : this.t('common.no');
                }

                return value;
            };

            const lines = [];
            for (const [key, value] of Object.entries(data)) {
                if (String(key).startsWith('_')) {
                    continue;
                }
                const label = humanize(key);
                if (Array.isArray(value)) {
                    lines.push(`**${label}**：`);
                    lines.push('');
                    value.forEach(item => lines.push(`- ${typeof item === 'object' && item !== null ? this.formatNestedValue(item, humanize, formatValue) : formatValue(key, item)}`));
                } else if (typeof value === 'object' && value !== null) {
                    lines.push(`**${label}**：`);
                    lines.push('');
                    for (const [subKey, subValue] of Object.entries(value)) {
                        lines.push(`- **${humanize(subKey)}**：${typeof subValue === 'object' && subValue !== null ? this.formatNestedValue(subValue, humanize, formatValue) : formatValue(subKey, subValue)}`);
                    }
                } else {
                    lines.push(`**${label}**：${formatValue(key, value)}`);
                }
            }

            return lines.join('\n');
        },

        formatNestedValue(obj, humanize, formatValue) {
            const h = humanize || ((key) => {
                if (typeof AiFieldLabels !== 'undefined') {
                    return AiFieldLabels.humanizeKey(key);
                }

                return String(key || '').replace(/[_-]/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
            });
            const v = formatValue || ((key, value) => {
                if (typeof AiFieldLabels !== 'undefined') {
                    return AiFieldLabels.humanizeValue(key, value);
                }

                if (typeof value === 'boolean') {
                    return value ? this.t('common.yes') : this.t('common.no');
                }

                return value;
            });

            if (Array.isArray(obj)) {
                return obj.map(item => typeof item === 'object' && item !== null ? this.formatNestedValue(item, h, v) : String(item)).join('，');
            }
            if (typeof obj !== 'object' || obj === null) {
                return String(obj);
            }
            return Object.entries(obj).map(([k, val]) => {
                const display = typeof val === 'object' && val !== null ? this.formatNestedValue(val, h, v) : String(v(k, val));
                return `${h(k)}：${display}`;
            }).join('，');
        },

        inferTypeFromContent(content) {
            if (typeof content !== 'string') {
                return 'markdown';
            }
            if (this.isTrustedRenderedHtml(content)) {
                return 'richtext';
            }
            return 'text';
        },

        isTrustedRenderedHtml(content) {
            if (!content || typeof content !== 'string') {
                return false;
            }

            const trimmed = content.trim();
            if (!trimmed || trimmed.includes('&lt;')) {
                return false;
            }

            const hasHtmlTag = /<\s*(div|p|table|img|ul|ol|li|h[1-6]|span|section|article|figure|blockquote|pre|code)\b/i.test(trimmed);
            if (!hasHtmlTag) {
                return false;
            }

            if (typeof isSelfContainedAiMessageHtml === 'function' && isSelfContainedAiMessageHtml(trimmed)) {
                return true;
            }

            return trimmed.includes('ai-product-edit-link');
        },

        isInlineRichTextFragment(content) {
            if (!content || typeof content !== 'string') {
                return false;
            }

            const trimmed = content.trim();
            if (!trimmed || trimmed.includes('&lt;') || !/<\s*\w+/i.test(trimmed)) {
                return false;
            }

            if (trimmed.includes('message-card')
                || trimmed.includes('ai-product-card')
                || trimmed.includes('ai-human-loop-result')
                || trimmed.includes('ai-form-helper-result')) {
                return false;
            }

            if (trimmed.includes('ai-product-edit-link')) {
                return true;
            }

            return !this.isTrustedRenderedHtml(trimmed);
        },

        // 渲染行内 Markdown（粗体、斜体、代码）
        renderInline(text) {
            return text
                .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                .replace(/\*(.+?)\*/g, '<em>$1</em>')
                .replace(/`(.+?)`/g, '<code>$1</code>');
        },

        copyMessage(content) {
            if (content === null || content === undefined) return;
            let copyText = '';
            if (typeof content === 'string') {
                copyText = content;
            } else if (typeof content === 'object') {
                try {
                    copyText = JSON.stringify(content, null, 2);
                } catch (e) {
                    copyText = String(content);
                }
            } else {
                copyText = String(content);
            }
            if (!copyText.trim()) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(copyText).catch(() => {});
            }
        },

        scrollToBottom() {
            this.$nextTick(() => {
                const container = this.$refs.chatContainer;
                if (container && container.scrollHeight && typeof container.scrollTop !== 'undefined') {
                    container.scrollTop = container.scrollHeight;
                }
            });
        },

        formatTime() {
            try {
                return new Date().toLocaleTimeString('zh-CN', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
            } catch (e) {
                return '';
            }
        },

        getLatestPendingConfirmationMessage() {
            return [...this.messages].reverse().find((msg) => {
                return msg.role === 'assistant' && this.isConfirmationPending(msg);
            }) || null;
        },

        isConfirmationPending(message) {
            if (!message || typeof message !== 'object') {
                return false;
            }

            if (message.confirmationStatus) {
                return message.confirmationStatus === 'pending' || message.confirmationStatus === 'submitting';
            }

            return !!(message.confirmationRequired && !message.confirmationResolved);
        },

        getConfirmationUi(message) {
            if (!message || typeof message !== 'object') {
                return {};
            }

            if (message.confirmationPayload?.ui && typeof message.confirmationPayload.ui === 'object') {
                return message.confirmationPayload.ui;
            }

            if (message.content && typeof message.content === 'object' && message.content.ui && typeof message.content.ui === 'object') {
                return message.content.ui;
            }

            return {};
        },

        getConfirmationTitle(message) {
            const ui = this.getConfirmationUi(message);
            return typeof ui.title === 'string' && ui.title.trim() ? ui.title.trim() : this.t('confirmation.title');
        },

        getConfirmationSubtitle(message) {
            const ui = this.getConfirmationUi(message);
            return typeof ui.subtitle === 'string' && ui.subtitle.trim()
                ? ui.subtitle.trim()
                : this.t('confirmation.confirm_write_product');
        },

        getConfirmationActionLabel(message, action) {
            const ui = this.getConfirmationUi(message);
            const actions = ui.actions && typeof ui.actions === 'object' ? ui.actions : {};

            if (action === 'confirm') {
                return typeof actions.confirm === 'string' && actions.confirm.trim() ? actions.confirm.trim() : this.t('confirmation.apply_to_product');
            }

            return typeof actions.cancel === 'string' && actions.cancel.trim() ? actions.cancel.trim() : this.t('confirmation.cancel_this');
        },

        setPendingConfirmationSubmitting(submitting) {
            const pendingMessage = this.getLatestPendingConfirmationMessage();
            if (pendingMessage) {
                pendingMessage.confirmationStatus = submitting ? 'submitting' : 'pending';
                pendingMessage.confirmationSubmitting = submitting;
            }
        },

        resolvePendingConfirmationMessages() {
            this.messages.forEach((msg) => {
                if (msg.role === 'assistant' && this.isConfirmationPending(msg)) {
                    msg.confirmationStatus = 'resolved';
                    msg.confirmationResolved = true;
                    msg.confirmationSubmitting = false;
                }
            });
        },

        releasePendingConfirmationMessages() {
            this.messages.forEach((msg) => {
                if (msg.role === 'assistant' && this.isConfirmationPending(msg)) {
                    msg.confirmationStatus = 'pending';
                    msg.confirmationSubmitting = false;
                }
            });
        },

        applyConfirmationStateToAssistantMessage(message, responseData) {
            const messageContent = responseData && typeof responseData.message_content === 'object'
                ? responseData.message_content
                : null;
            const normalizedType = typeof messageContent?.type === 'string' ? messageContent.type : '';
            const normalizedContent = messageContent ? messageContent.content : null;

            if (normalizedType) {
                message.type = this.normalizeMessageType(normalizedType);
            }

            if (normalizedContent !== null && normalizedContent !== undefined) {
                message.content = normalizedContent;
            }

            if (message.content !== null && message.content !== undefined) {
                this.renderMessageWithRenderer(message.type, message.content, messageContent?.meta || responseData?.meta || {})
                    .then((html) => {
                        if (typeof html === 'string' && html.trim() !== '') {
                            message.content = html;
                            message.type = 'richtext';
                        }
                    })
                    .catch(() => {});
            }

            const nestedConfirmation = responseData?.data && typeof responseData.data === 'object'
                ? responseData.data
                : null;
            if (responseData.confirmation_required || nestedConfirmation?.confirmation_required || message.type === 'confirmation') {
                message.confirmationStatus = 'pending';
                message.confirmationRequired = true;
                message.confirmationResolved = false;
                message.confirmationSubmitting = false;
                message.confirmationContext = this.buildConfirmationContext({
                    scene: this.getCurrentSceneForApi(),
                    sceneKey: this.getConversationStorageKey(this.currentView),
                    conversationId: responseData.conversation_id || this.conversationIds?.[this.getConversationStorageKey(this.currentView)] || null,
                    clientSessionId: this.ensureClientSessionId(this.getConversationStorageKey(this.currentView))
                });
                message.confirmationPayload = this.buildConfirmationPayload({
                    confirmationId: responseData.confirmation_payload?.confirmation_id || nestedConfirmation?.confirmation_id,
                    toolName: responseData.confirmation_payload?.tool_name || nestedConfirmation?.tool_name,
                    arguments: responseData.confirmation_payload?.arguments || nestedConfirmation?.arguments || null,
                    ui: responseData.confirmation_payload?.ui || responseData.confirmation_ui || nestedConfirmation?.ui || null,
                });
                return;
            }

            const msgContent = typeof message.content === 'string' ? message.content : '';

            // 优先使用结构化字段判断确认状态，文本匹配作为兜底
            if (responseData.confirmation_resolved) {
                this.resolvePendingConfirmationMessages();
            } else if (responseData.confirmation_pending) {
                this.releasePendingConfirmationMessages();
            } else if (typeof responseData.message === 'string') {
                if (this.isConfirmationResolvedMessage(responseData.message)) {
                    this.resolvePendingConfirmationMessages();
                } else if (this.messageIncludesAny(responseData.message, ['errors.confirmation_pending_snippet'])) {
                    this.releasePendingConfirmationMessages();
                } else if (this.messageIncludesAny(responseData.message, [
                    'errors.confirmation_not_found_snippet',
                    'errors.confirmation_expired_snippet',
                    'errors.confirmation_retry_snippet',
                ])) {
                    this.resolvePendingConfirmationMessages();
                }
            }
        },
    };
}

export { createAiAgentMessageModule };
