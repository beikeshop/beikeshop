import { resolveAiAgentRoute, buildConversationMessagesUrl } from './routes';

/**
 * AI Agent Widget 模块：helper
 * 说明：由原 ai-agent-widget.js 拆分，保持行为不变。
 */

function createAiAgentHelperModule(config) {
    return {
// ===== 辅助功能 =====
        checkUnread() {
            if (this._unreadPromise) {
                return this._unreadPromise;
            }

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                this._unreadPromise = fetch(resolveAiAgentRoute(config.routes, 'notifications'), {
                    headers: {
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    }
                })
                    .then(r => {
                        if (!r.ok) {
                            throw new Error(`HTTP ${r.status}`);
                        }
                        return r.json();
                    })
                    .then(data => {
                        if (data && typeof data.count === 'number') {
                            this.hasUnread = data.count > 0;
                        }
                    })
                    .catch(() => {
                        // 静默失败
                    })
                    .finally(() => {
                        this._unreadPromise = null;
                    });

                return this._unreadPromise;
            } catch (e) {
                // 静默失败
                this._unreadPromise = null;
            }
        },

        getHistoryLoadErrorMessage(data, status) {
            const errorCode = data?.error_code || data?.code || '';

            if (status === 409 || errorCode === 'SCENE_MISMATCH') {
                return this.t('errors.history_scene_mismatch');
            }

            if (status === 404 || errorCode === 'NOT_FOUND') {
                return this.t('errors.history_not_found');
            }

            if (status === 403 || errorCode === 'FORBIDDEN') {
                return this.t('errors.history_forbidden');
            }

            if (status === 401 || errorCode === 'UNAUTHENTICATED') {
                return this.t('errors.history_unauthenticated');
            }

            return data?.message || this.t('errors.history_load_failed');
        },

        async loadChat(item) {
            if (!item || !item.id) return;

            if (this.loadingHistoryChatId) {
                return;
            }

            this.loadingHistoryChatId = item.history_key || item.id;

            try {
                if (this._backendRestorePromise) {
                    await this._backendRestorePromise;
                }

                await this.ensureSceneConfigLoaded();

                const targetView = this.getViewForAgentScene(item.scene);
                if (!targetView) {
                    alert(this.t('errors.history_unknown_scene'));
                    return;
                }

                const storageKey = this.getConversationStorageKey(targetView);
                const expectedBackendScene = item.scene || this.getSceneHandle(storageKey);

                this.ensureSceneState(storageKey);
                this.conversations[storageKey] = [];
                if (
                    this.isChatView(this.currentView)
                    && this.getConversationStorageKey(this.currentView) === storageKey
                ) {
                    this.messages = [];
                    this.messageId = 0;
                }

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                const messagesUrl = buildConversationMessagesUrl(config.routes, item.id, expectedBackendScene);

                const response = await fetch(messagesUrl, {
                    headers: {
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    }
                });

                let data = null;
                try {
                    data = await response.json();
                } catch (parseError) {
                    console.error('解析历史会话响应失败:', parseError);
                }

                if (!response.ok || !data?.success) {
                    alert(this.getHistoryLoadErrorMessage(data, response.status));
                    return;
                }

                if (!Array.isArray(data.data)) {
                    alert(this.t('errors.history_invalid_format'));
                    return;
                }

                const backendScene = data.scene || '';
                if (backendScene && backendScene !== expectedBackendScene) {
                    alert(this.getHistoryLoadErrorMessage({ error_code: 'SCENE_MISMATCH' }, 409));
                    return;
                }

                this.ensureSceneState(storageKey);
                this.conversations[storageKey] = await this.normalizeConversationMessages(data.data);
                this.conversationMessageIds[storageKey] = data.data.length > 0
                    ? Math.max(...data.data.map(m => m.id))
                    : 0;
                this.conversationIds[storageKey] = item.id;
                this.clientSessionIds[storageKey] = this.generateClientSessionId();
                this.saveConversationIdsToStorage();
                this.saveClientSessionIdsToStorage();

                this.switchView(targetView);

                if (data.title) {
                    this.pageTitle = data.title;
                }

                this.$nextTick(() => {
                    this.scrollToBottom();
                });
            } catch (e) {
                console.error('加载对话消息失败:', e);
                alert(this.t('errors.history_load_failed'));
            } finally {
                this.loadingHistoryChatId = null;
            }
        },

        adjustButtonPosition() {
            try {
                this.$nextTick(() => {
                    const scrollContainers = [
                        document.querySelector('.main-content'),
                        document.querySelector('.content-wrapper'),
                        document.querySelector('.page-content'),
                        document.querySelector('#content'),
                        document.querySelector('main'),
                        document.querySelector('.container-fluid'),
                        document.body
                    ].filter(el => el !== null);

                    let scrollbarWidth = 0;

                    for (const container of scrollContainers) {
                        if (container.scrollHeight > container.clientHeight) {
                            scrollbarWidth = container.offsetWidth - container.clientWidth;
                            if (scrollbarWidth > 0) {
                                break;
                            }
                        }
                    }

                    if (scrollbarWidth === 0 && document.body.scrollHeight > window.innerHeight) {
                        scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;
                    }

                    const floatBtn = document.querySelector('.ai-agent-float-btn');
                    if (floatBtn) {
                        const rightPosition = scrollbarWidth > 0 ? scrollbarWidth : 0;
                        floatBtn.style.right = `${rightPosition}px`;
                    }
                });
            } catch (e) {
                console.warn('Failed to adjust button position:', e);
            }
        }
    };
}

export { createAiAgentHelperModule };
