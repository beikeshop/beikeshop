import { AI_AGENT_CONFIG, buildPersistableViewSet } from '../widget-helpers';
import { buildConversationMessagesUrl } from './routes';

/**
 * AI Agent Widget 模块：persistence
 * 说明：由原 ai-agent-widget.js 拆分，保持行为不变。
 */

function createAiAgentPersistenceModule() {
    return {
// ===== 对话持久化（localStorage + 后端恢复） =====

        /**
         * 保存当前所有对话的 conversationId 映射到 localStorage
         * 只保存有值的 conversationId
         */
        saveConversationIdsToStorage() {
            try {
                if (typeof localStorage === 'undefined') {
                    return;
                }

                let ids = {};
                const saved = localStorage.getItem(AI_AGENT_CONFIG.STORAGE.CONVERSATION_IDS_KEY);
                if (saved) {
                    ids = JSON.parse(saved);
                }

                for (const [key, value] of Object.entries(this.conversationIds || {})) {
                    if (value) {
                        ids[key] = value;
                    } else if (Object.prototype.hasOwnProperty.call(this.conversationIds, key)) {
                        delete ids[key];
                    }
                }

                localStorage.setItem(AI_AGENT_CONFIG.STORAGE.CONVERSATION_IDS_KEY, JSON.stringify(ids));
            } catch (e) {
                console.warn('Failed to save conversation IDs to localStorage:', e);
            }
        },

        /**
         * dashboard 与 chat 共用 admin 会话存储，迁移旧 localStorage 键。
         */
        migrateLegacyConversationStorageKeys() {
            const legacyKeys = ['dashboard'];

            legacyKeys.forEach((legacyKey) => {
                if (this.conversationIds?.[legacyKey] && !this.conversationIds.chat) {
                    this.conversationIds.chat = this.conversationIds[legacyKey];
                }

                if (Array.isArray(this.conversations?.[legacyKey]) && this.conversations[legacyKey].length > 0) {
                    if (!Array.isArray(this.conversations.chat) || this.conversations.chat.length === 0) {
                        this.conversations.chat = this.conversations[legacyKey];
                    }
                }

                if (this.clientSessionIds?.[legacyKey] && !this.clientSessionIds.chat) {
                    this.clientSessionIds.chat = this.clientSessionIds[legacyKey];
                }

                if (typeof this.conversationMessageIds?.[legacyKey] === 'number') {
                    this.conversationMessageIds.chat = Math.max(
                        this.conversationMessageIds.chat || 0,
                        this.conversationMessageIds[legacyKey]
                    );
                }

                delete this.conversationIds[legacyKey];
                delete this.conversations[legacyKey];
                delete this.clientSessionIds[legacyKey];
                delete this.conversationMessageIds[legacyKey];
            });

            this.saveConversationIdsToStorage();
            this.saveClientSessionIdsToStorage();
        },

        /**
         * 从 localStorage 读取之前保存的 conversationId 映射
         */
        loadConversationIdsFromStorage() {
            try {
                const saved = typeof localStorage !== 'undefined'
                    ? localStorage.getItem(AI_AGENT_CONFIG.STORAGE.CONVERSATION_IDS_KEY)
                    : null;
                if (saved) {
                    const parsed = JSON.parse(saved);
                    // 合并到现有的 conversationIds，不覆盖已有的
                    for (const [key, value] of Object.entries(parsed)) {
                        if (value) {
                            this.conversationIds[key] = this.conversationIds[key] || value;
                        }
                    }
                    this.migrateLegacyConversationStorageKeys();
                    return parsed;
                }
            } catch (e) {
                console.warn('Failed to load conversation IDs from localStorage:', e);
            }
            return {};
        },

        generateClientSessionId() {
            if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
                return crypto.randomUUID();
            }

            return `client-${Date.now()}-${Math.random().toString(16).slice(2)}`;
        },

        ensureClientSessionId(sceneKey) {
            if (!this.clientSessionIds[sceneKey]) {
                this.clientSessionIds[sceneKey] = this.generateClientSessionId();
                this.saveClientSessionIdsToStorage();
            }

            return this.clientSessionIds[sceneKey];
        },

        ensureAllClientSessionIds() {
            this.getChatViews().forEach((sceneKey) => {
                this.ensureClientSessionId(sceneKey);
            });
        },

        saveClientSessionIdsToStorage() {
            try {
                if (typeof localStorage !== 'undefined') {
                    localStorage.setItem(
                        AI_AGENT_CONFIG.STORAGE.CLIENT_SESSION_IDS_KEY,
                        JSON.stringify(this.clientSessionIds)
                    );
                }
            } catch (e) {
                console.warn('Failed to save client session IDs to localStorage:', e);
            }
        },

        loadClientSessionIdsFromStorage() {
            try {
                const saved = typeof localStorage !== 'undefined'
                    ? localStorage.getItem(AI_AGENT_CONFIG.STORAGE.CLIENT_SESSION_IDS_KEY)
                    : null;

                if (!saved) {
                    return;
                }

                const parsed = JSON.parse(saved);
                this.clientSessionIds = {
                    ...this.clientSessionIds,
                    ...parsed,
                };
            } catch (e) {
                console.warn('Failed to load client session IDs from localStorage:', e);
            }
        },

        loadSidebarCollapsedFromStorage() {
            try {
                if (typeof localStorage === 'undefined') {
                    return;
                }

                const saved = localStorage.getItem(AI_AGENT_CONFIG.STORAGE.SIDEBAR_COLLAPSED_KEY);
                this.sidebarCollapsed = saved === 'true';
            } catch (e) {
                console.warn('Failed to load sidebar collapsed state from localStorage:', e);
            }
        },

        isPersistableView(view) {
            if (!view || typeof view !== 'string') {
                return false;
            }

            return buildPersistableViewSet(this.navigationMenus || []).has(view);
        },

        saveCurrentViewToStorage(view) {
            if (!this.isPersistableView(view)) {
                return;
            }

            try {
                if (typeof localStorage !== 'undefined') {
                    localStorage.setItem(AI_AGENT_CONFIG.STORAGE.CURRENT_VIEW_KEY, view);
                }
            } catch (e) {
                console.warn('Failed to save current view to localStorage:', e);
            }
        },

        loadCurrentViewFromStorage() {
            try {
                if (typeof localStorage === 'undefined') {
                    return null;
                }

                const saved = localStorage.getItem(AI_AGENT_CONFIG.STORAGE.CURRENT_VIEW_KEY);
                return typeof saved === 'string' && saved !== '' ? saved : null;
            } catch (e) {
                console.warn('Failed to load current view from localStorage:', e);
                return null;
            }
        },

        applyPersistedViewState() {
            let view = this.currentView;

            if (!this.isPersistableView(view)) {
                const saved = this.loadCurrentViewFromStorage();
                view = saved && this.isPersistableView(saved) ? saved : (this.defaultScene || 'dashboard');
                this.currentView = view;
            }

            this.ensureSceneState(view);

            if (this.viewStates[view]) {
                this.viewStates[view].loaded = true;
            }

            if (this.isChatView(view)) {
                this.viewStates.chat.loaded = true;
                this.viewStates.chat.dataLoaded = true;

                if (this.viewStates[view]) {
                    this.viewStates[view].dataLoaded = true;
                }

                this.syncMessagesToCurrentView();
            } else if (view === 'history') {
                this.loadHistoryData();
            } else if (this.viewStates[view] && !this.viewStates[view].dataLoaded) {
                this.preloadViewData(view);
            }

            this.pageTitle = this.getPageTitle(view);
        },

        saveSidebarCollapsedToStorage() {
            try {
                if (typeof localStorage === 'undefined') {
                    return;
                }

                localStorage.setItem(
                    AI_AGENT_CONFIG.STORAGE.SIDEBAR_COLLAPSED_KEY,
                    this.sidebarCollapsed ? 'true' : 'false'
                );
            } catch (e) {
                console.warn('Failed to save sidebar collapsed state to localStorage:', e);
            }
        },

        /**
         * 从 localStorage 中移除指定的 conversationId
         */
        removeConversationIdFromStorage(sceneKey) {
            try {
                if (typeof localStorage !== 'undefined') {
                    const saved = localStorage.getItem(AI_AGENT_CONFIG.STORAGE.CONVERSATION_IDS_KEY);
                    if (saved) {
                        const parsed = JSON.parse(saved);
                        delete parsed[sceneKey];
                        localStorage.setItem(AI_AGENT_CONFIG.STORAGE.CONVERSATION_IDS_KEY, JSON.stringify(parsed));
                    }
                }
            } catch (e) {
                console.warn('Failed to remove conversation ID from localStorage:', e);
            }
        },

        /**
         * 从后端恢复所有有 conversationId 的场景的消息
         */
        async restoreConversationsFromBackend() {
            if (this._backendRestorePromise) {
                return this._backendRestorePromise;
            }

            this._backendRestorePromise = this._restoreConversationsFromBackend();

            try {
                return await this._backendRestorePromise;
            } finally {
                this._backendRestorePromise = null;
            }
        },

        async _restoreConversationsFromBackend() {
            const savedIds = this.loadConversationIdsFromStorage();
            if (!savedIds || Object.keys(savedIds).length === 0) {
                return;
            }

            this.ensureAllSceneState();
            this.migrateLegacyConversationStorageKeys();

            const sceneKeyToBackendScene = {};
            this.getChatViews().forEach((sceneKey) => {
                sceneKeyToBackendScene[sceneKey] = this.getSceneHandle(sceneKey);
            });
            sceneKeyToBackendScene.dashboard = sceneKeyToBackendScene.chat;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

            const normalizedIds = {};
            for (const [rawKey, convId] of Object.entries(savedIds)) {
                const storageKey = rawKey === 'dashboard' ? 'chat' : rawKey;
                if (convId && ! normalizedIds[storageKey]) {
                    normalizedIds[storageKey] = convId;
                }
            }

            const requested = new Set();
            for (const [storageKey, convId] of Object.entries(normalizedIds)) {
                if (!convId) continue;

                // 跳过 'admin' 场景（不持久化）
                if (storageKey === 'admin') continue;

                if (Array.isArray(this.conversations[storageKey]) && this.conversations[storageKey].length > 0) {
                    continue;
                }

                const expectedBackendScene = sceneKeyToBackendScene[storageKey];
                if (!expectedBackendScene) {
                    this.removeConversationIdFromStorage(storageKey);
                    delete this.conversationIds[storageKey];
                    continue;
                }

                const requestKey = `${storageKey}:${convId}`;
                if (requested.has(requestKey)) {
                    continue;
                }
                requested.add(requestKey);

                try {
                    const messagesUrl = buildConversationMessagesUrl(config.routes, convId, expectedBackendScene);
                    const response = await fetch(messagesUrl, {
                        headers: {
                            'X-CSRF-TOKEN': csrfToken || '',
                            'Accept': 'application/json'
                        }
                    });

                    if (response.status === 409) {
                        this.removeConversationIdFromStorage(storageKey);
                        delete this.conversationIds[storageKey];
                        continue;
                    }

                    const data = await response.json();
                    if (!data.success) {
                        if (data.error_code === 'SCENE_MISMATCH' || response.status === 404 || data.error_code === 'NOT_FOUND') {
                            this.removeConversationIdFromStorage(storageKey);
                            delete this.conversationIds[storageKey];
                        }
                        continue;
                    }

                    if (data.data && data.data.length > 0) {
                        const backendScene = data.scene || '';
                        if (backendScene && backendScene !== expectedBackendScene) {
                            this.removeConversationIdFromStorage(storageKey);
                            delete this.conversationIds[storageKey];
                            continue;
                        }

                        this.ensureSceneState(storageKey);
                        this.conversations[storageKey] = await this.normalizeConversationMessages(data.data);
                        this.conversationIds[storageKey] = convId;
                        this.conversationMessageIds[storageKey] = data.data.length > 0
                            ? Math.max(...data.data.map(m => m.id))
                            : 0;
                    }
                } catch (e) {
                }
            }

            this.saveConversationIdsToStorage();
        },
    };
}

export { createAiAgentPersistenceModule };
