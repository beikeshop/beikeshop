import { createMessageRenderer, openAiImageLightbox } from '../widget-helpers';

/**
 * AI Agent Widget 模块：lifecycle
 * 说明：由原 ai-agent-widget.js 拆分，保持行为不变。
 */

function createAiAgentLifecycleModule(config) {
    return {
// ===== 初始化 =====
        init() {
            if (this._initialized) {
                return;
            }

            this._initialized = true;

            try {
                this.messageRenderer = createMessageRenderer();
                this.loadSettings();
                this.checkUnread();
                this.ensureSceneConfigLoaded();
                this.ensureAllSceneState();
                this.loadClientSessionIdsFromStorage();
                this.loadSidebarCollapsedFromStorage();
                this.ensureAllClientSessionIds();
                this.applyPersistedViewState();
                // 恢复之前保存的对话（从 localStorage + 后端）
                this._backendRestorePromise = this.restoreConversationsFromBackend().then(() => {
                    this.syncMessagesToCurrentView();
                });

                // 定义命名事件处理器以便后续清理
                this._eventHandlers.keyDown = (e) => {
                    if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
                        e.preventDefault();
                        if (!this.isOpen) {
                            this.openDrawer();
                            this.switchView('chat');
                        }
                    }
                };

                this._eventHandlers.resize = () => {
                    this.adjustButtonPosition();
                };

                this._eventHandlers.agentChanged = (e) => {
                    if (e && e.detail && e.detail.handle) {
                        this.currentAgent = e.detail.handle;
                    }
                };
                this._eventHandlers.dynamicActionClick = (e) => {
                    const rawTarget = e?.target || null;
                    const targetElement = rawTarget instanceof Element
                        ? rawTarget
                        : rawTarget?.parentElement || null;
                    const zoomableImage = targetElement?.closest?.('.ai-product-card__zoomable');
                    if (zoomableImage) {
                        e.preventDefault();
                        e.stopPropagation();
                        const previewSrc = zoomableImage.dataset.previewSrc
                            || zoomableImage.getAttribute('data-preview-src')
                            || zoomableImage.src
                            || '';
                        openAiImageLightbox(previewSrc, zoomableImage.alt || '');
                        return;
                    }
                    const formHelperBtn = targetElement?.closest?.('[data-form-helper-action]');
                    if (formHelperBtn) {
                        e.preventDefault();
                        this.handleFormHelperAction(formHelperBtn);
                        return;
                    }
                    const humanInLoopBtn = targetElement?.closest?.('[data-human-in-loop-action]');
                    if (humanInLoopBtn) {
                        e.preventDefault();
                        const hilRoot = humanInLoopBtn.closest('.ai-human-loop-result:not(.ai-form-helper-result)');
                        if (hilRoot?.getAttribute('data-human-in-loop-resolved')) {
                            return;
                        }
                        this.handleHumanInLoopAction(humanInLoopBtn);
                        return;
                    }
                    const listPageBtn = targetElement?.closest?.('.ai-article-list-btn, .ai-product-list-btn');
                    if (listPageBtn) {
                        e.preventDefault();
                        if (listPageBtn.getAttribute('aria-disabled') === 'true') {
                            return;
                        }
                        this.handleListPaginationAction(listPageBtn);
                        return;
                    }
                    const confirmationBtn = targetElement?.closest?.('[data-confirmation-action]');
                    if (confirmationBtn) {
                        e.preventDefault();
                        const action = String(confirmationBtn.dataset.confirmationAction || '').trim();
                        this.sendConfirmationAction(action === 'cancel' ? 'cancel' : 'confirm');
                        return;
                    }
                };

                // 注册事件监听器
                if (typeof document !== 'undefined') {
                    document.addEventListener('keydown', this._eventHandlers.keyDown);
                    window.addEventListener('resize', this._eventHandlers.resize);
                    window.addEventListener('agent-changed', this._eventHandlers.agentChanged);
                    document.addEventListener('click', this._eventHandlers.dynamicActionClick);
                }

                // 初始调整按钮位置
                setTimeout(() => {
                    this.adjustButtonPosition();
                }, 100);

                // 设置全局实例引用，供 HTML 按钮 onclick 使用
                this.syncAiAgentDrawerInstance();
            } catch (e) {
                console.warn('AI Agent init error:', e);
            }
        },

        syncAiAgentDrawerInstance() {
            if (typeof window !== 'undefined') {
                window.aiAgentDrawerInstance = this;
            }
        },

        handleChatDynamicClick(event) {
            this.syncAiAgentDrawerInstance();
            if (typeof this._eventHandlers?.dynamicActionClick === 'function') {
                this._eventHandlers.dynamicActionClick(event);
            }
        },

        async renderMessageWithRenderer(type, data, meta = {}) {
            const normalizedType = String(type || 'text').trim().toLowerCase();
            if (normalizedType === 'richtext') {
                if (typeof data === 'string' && data.trim() !== '') {
                    return this.renderContent(data.trim(), 'richtext');
                }

                if (data && typeof data === 'object') {
                    const inlineHtml = typeof data.html === 'string' && data.html.trim() !== ''
                        ? data.html.trim()
                        : (typeof data.message === 'string' ? data.message.trim() : '');
                    if (inlineHtml !== '' && this.isInlineRichTextFragment(inlineHtml)) {
                        return this.renderContent(inlineHtml, 'richtext');
                    }
                }
            }

            const envelopeCandidate = (data && typeof data === 'object' && this.isToolResultEnvelope(data))
                ? data
                : (data && typeof data === 'object' ? (data.message ?? data.text ?? data) : data);
            const envelopeHtml = this.renderToolResultEnvelope(envelopeCandidate);
            if (envelopeHtml) {
                return envelopeHtml;
            }

            if (!this.messageRenderer) {
                return this.renderContent(data, type);
            }

            try {
                const normalizedData = data && typeof data === 'object' ? { ...data } : { message: String(data || '') };
                if (typeof normalizedData.message === 'string') {
                    const coercedMessage = this.coerceAssistantMessageContent(normalizedData.message);
                    if (typeof coercedMessage === 'string') {
                        normalizedData.message = coercedMessage;
                    } else if (coercedMessage && typeof coercedMessage === 'object' && coercedMessage.content) {
                        return coercedMessage.content;
                    }
                }

                const rendererType = this.normalizeRendererType(type, normalizedData);
                const rendered = await this.messageRenderer.render({
                    type: rendererType,
                    data: normalizedData,
                    meta: meta && typeof meta === 'object' ? meta : {},
                });

                if (typeof rendered === 'string' && rendered.trim() !== '') {
                    return rendered;
                }

                return this.renderContent(data, type);
            } catch (error) {
                console.warn('MessageRenderer render failed, fallback to local render', error);
                return this.renderContent(data, type);
            }
        },

        normalizeRendererType(type, data = null) {
            const normalized = String(type || 'text').trim().toLowerCase();
            const alias = {
                markdown: 'text',
                artifact: 'card',
                approval: 'confirmation',
                richtext: 'card',
            };

            const mapped = alias[normalized] || normalized;

            if (mapped === 'table') {
                const hasTableItems = !!(data && typeof data === 'object' && Array.isArray(data.items) && data.items.length > 0);
                if (!hasTableItems && data && typeof data === 'object') {
                    return 'card';
                }
            }

            if (mapped === 'card' && (!data || typeof data !== 'object')) {
                return 'text';
            }

            if (this.messageRenderer?.registry?.has && this.messageRenderer.registry.has(mapped)) {
                return mapped;
            }

            return 'text';
        },
    };
}

export { createAiAgentLifecycleModule };
