import { resolveAiAgentRoute } from './routes';
import { AI_AGENT_CONFIG } from '../widget-helpers';

/**
 * AI Agent Widget 模块：view
 * 说明：由原 ai-agent-widget.js 拆分，保持行为不变。
 */

function createAiAgentViewModule(config) {
    return {
// ===== 抽屉控制 =====
        toggleDrawer() {
            this.isOpen = !this.isOpen;
            if (this.isOpen) {
                this.hasUnread = false;
                this.hideFloatButton();
                this.warmSystemViews();
            } else {
                this.showFloatButton();
            }
        },

        openDrawer() {
            this.isOpen = true;
            this.hasUnread = false;
            this.hideFloatButton();
            this.warmSystemViews();
            if (typeof this.syncAiAgentDrawerInstance === 'function') {
                this.syncAiAgentDrawerInstance();
            }
        },

        closeDrawer() {
            this.isOpen = false;
            this.showFloatButton();
        },

        showFloatButton() {
            const btn = document.getElementById('ai-agent-float-btn');
            if (btn) {
                btn.style.display = 'flex';
            }
        },

        hideFloatButton() {
            const btn = document.getElementById('ai-agent-float-btn');
            if (btn) {
                btn.style.display = 'none';
            }
        },

        warmSystemViews() {
            if (this.hasWarmedSystemViews) {
                return;
            }

            this.hasWarmedSystemViews = true;

            const warmViews = () => {
                ['history', 'settings'].forEach((view) => {
                    this.preloadViewData(view);
                });
            };

            if (typeof window !== 'undefined' && typeof window.requestIdleCallback === 'function') {
                window.requestIdleCallback(() => {
                    warmViews();
                }, {timeout: 1200});
                return;
            }

            setTimeout(() => {
                warmViews();
            }, 150);
        },

        preloadViewData(view) {
            if (!this.viewStates[view] || this.viewStates[view].dataLoaded) {
                return Promise.resolve();
            }

            if (this.viewLoadPromises[view]) {
                return this.viewLoadPromises[view];
            }

            this.viewLoadPromises[view] = Promise.resolve(this.loadViewData(view)).finally(() => {
                this.viewLoadPromises[view] = null;
            });

            return this.viewLoadPromises[view];
        },

        // ===== 视图切换（按需加载） =====
        switchView(view) {
            if (!view || typeof view !== 'string') {
                view = 'dashboard';
            }

            const previousView = this.currentView;
            if (previousView && previousView !== view && this.isChatView(previousView)) {
                this.saveCurrentConversation();
            }

            if (!this.isChatView(view) && this.isChatView(previousView)) {
                this.messages = [];
            }

            this.ensureSceneState(view);

            // 先更新 currentView，这样 syncMessagesToCurrentView 才能正确同步
            this.currentView = view;

            // 标记视图为已加载
            if (this.viewStates[view]) {
                this.viewStates[view].loaded = true;
            }

            // 历史记录每次进入都重新拉取；其它视图仅在首次加载时拉取数据
            if (view === 'history') {
                this.loadHistoryData();
            } else if (this.viewStates[view] && !this.viewStates[view].dataLoaded) {
                this.preloadViewData(view);
            }

            // 如果切换到聊天类视图，确保 chat 视图状态也被标记为已加载
            if (this.isChatView(view)) {
                this.viewStates.chat.loaded = true;
                if (!this.viewStates.chat.dataLoaded) {
                    this.viewStates.chat.dataLoaded = true;
                }

                const syncChatView = () => {
                    this.syncMessagesToCurrentView();
                };

                if (this._backendRestorePromise) {
                    this._backendRestorePromise.then(syncChatView);
                } else {
                    syncChatView();
                }
            }

            const sceneKey = this.getSceneKey(view);
            const storageKey = this.getConversationStorageKey(view);
            this.pageTitle = this.getPageTitle(view);

            // 切换到聊天类视图时，如果当前没有消息，显示欢迎消息
            if (this.isChatView(view)) {
                // 同步消息后，如果消息为空则显示欢迎消息
                // 闭包捕获 view 和 sceneKey，防止快速切换场景时消息串到其他场景
                this.$nextTick(() => {
                    if (this.currentView !== view) return;
                    if (this.conversations[storageKey].length === 0 && this.sceneConfig[sceneKey]) {
                        const welcomeMsg = {
                            id: ++this.conversationMessageIds[storageKey],
                            role: 'assistant',
                            content: this.sceneConfig[sceneKey].welcomeMessage || this.t('scenes.default_welcome'),
                            time: this.formatTime()
                        };
                        this.conversations[storageKey].push(welcomeMsg);
                        if (this.currentView === view) {
                            this.messages = this.conversations[storageKey];
                            this.messageId = this.conversationMessageIds[storageKey];
                        }
                    }
                });
            }

            this.saveCurrentViewToStorage(view);
        },

        // ===== 获取当前场景的对话 =====
        getCurrentConversation() {
            const storageKey = this.getConversationStorageKey(this.currentView);
            return this.conversations[storageKey] || [];
        },

        // ===== 获取当前场景的消息ID计数器 =====
        getCurrentMessageId() {
            const storageKey = this.getConversationStorageKey(this.currentView);
            return this.conversationMessageIds[storageKey] || 0;
        },

        // ===== 设置当前场景的消息ID计数器 =====
        setCurrentMessageId(id) {
            const storageKey = this.getConversationStorageKey(this.currentView);
            this.conversationMessageIds[storageKey] = id;
        },

        // ===== 获取场景键名 =====
        getSceneKey(view) {
            if (!view || typeof view !== 'string') {
                return 'dashboard';
            }

            return view;
        },

        /**
         * dashboard 与 chat 共用同一套会话存储（均映射到 admin Agent）。
         */
        getConversationStorageKey(view) {
            const sceneKey = this.getSceneKey(view);
            return sceneKey === 'dashboard' ? 'chat' : sceneKey;
        },

        currentQuickPrompts() {
            const sceneKey = this.getSceneKey(this.currentView);
            const scene = this.sceneConfig[sceneKey];

            if (!scene || !Array.isArray(scene.quickPrompts)) {
                return [];
            }

            return scene.quickPrompts;
        },

        shouldShowQuickPrompts() {
            if (!this.suggestEnabled) {
                return false;
            }

            return this.currentQuickPrompts().length > 0 && this.messages.length <= 1;
        },

        hasUserMessages() {
            return this.messages.some((message) => message.role === 'user');
        },

        shouldShowInlineQuickPrompts(message, index) {
            if (!this.shouldShowQuickPrompts()) {
                return false;
            }

            if (!message || message.role !== 'assistant' || message.confirmationRequired || message.streaming) {
                return false;
            }

            return index === 0 && !this.hasUserMessages();
        },

        isSceneLoading(storageKey) {
            if (!storageKey) {
                return false;
            }

            return !!this.loadingByScene[storageKey];
        },

        isCurrentSceneLoading() {
            const storageKey = this.getConversationStorageKey(this.currentView);
            return this.isSceneLoading(storageKey);
        },

        setSceneLoading(storageKey, loading) {
            if (!storageKey) {
                return;
            }

            this.loadingByScene[storageKey] = !!loading;
        },

        // ===== 同步消息到当前视图 =====
        syncMessagesToCurrentView() {
            const storageKey = this.getConversationStorageKey(this.currentView);
            this.ensureSceneState(storageKey);
            const storedMessages = Array.isArray(this.conversations[storageKey])
                ? this.conversations[storageKey]
                : [];

            if (storedMessages.length > 0) {
                // 使用副本，避免不同场景共享同一 messages 数组引用
                this.messages = storedMessages.slice();
                this.conversations[storageKey] = this.messages;
                this.messageId = this.getCurrentMessageId();
            } else {
                this.messages = [];
                this.conversations[storageKey] = this.messages;
                this.messageId = 0;
            }
        },

        // ===== 保存当前对话 =====
        saveCurrentConversation() {
            const storageKey = this.getConversationStorageKey(this.currentView);
            this.conversations[storageKey] = this.messages;
            this.setCurrentMessageId(this.messageId);
            // 持久化 conversationId 到 localStorage
            this.saveConversationIdsToStorage();
            this.saveClientSessionIdsToStorage();
        },

        // ===== 显示欢迎消息 =====
        showWelcomeMessage(sceneKey) {
            // 如果当前没有消息，显示欢迎消息
            if (this.messages.length === 0 && this.sceneConfig[sceneKey]) {
                const welcomeMsg = {
                    id: ++this.messageId,
                    role: 'assistant',
                    content: this.sceneConfig[sceneKey].welcomeMessage || this.t('scenes.default_welcome'),
                    time: this.formatTime()
                };
                this.messages.push(welcomeMsg);
            }
        },

        // ===== 按需加载视图数据 =====
        async loadViewData(view) {
            switch(view) {
                case 'history':
                    await this.ensureSceneConfigLoaded();
                    await this.loadHistoryData();
                    break;
                case 'settings':
                    await this.loadSettingsData();
                    break;
                case 'tools':
                    await this.loadToolsData();
                    break;
                case 'dashboard':
                    // Dashboard 默认已加载
                    break;
                default:
                    if (this.isChatView(view)) {
                        if (Object.keys(this.sceneConfig).length === 0) {
                            await this.loadSceneConfig();
                        }
                    }

                    if (this.viewStates[view]) {
                        this.viewStates[view].dataLoaded = true;
                    }
            }
        },

        async ensureSceneConfigLoaded() {
            if (this._sceneConfigLoadPromise) {
                await this._sceneConfigLoadPromise;
                return;
            }

            this._sceneConfigLoadPromise = this.loadSceneConfig().finally(() => {
                this._sceneConfigLoadPromise = null;
            });

            await this._sceneConfigLoadPromise;
        },

        // ===== 加载场景配置 =====
        async loadSceneConfig() {
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                const response = await fetch(resolveAiAgentRoute(config.routes, 'sceneConfig'), {
                    headers: {
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();
                if (data.success && data.data) {
                    this.sceneConfig = data.data.scenes || {};
                    this.navigationMenus = Array.isArray(data.data.navigation)
                        ? [...data.data.navigation].sort((a, b) => (a.sort || 0) - (b.sort || 0))
                        : this.navigationMenus;
                    this.ensureAllSceneState();
                    this.defaultScene = data.data.defaultScene || this.defaultScene;
                    this.iconUrl = data.data.icon || '';
                    this.agentName = data.data.agentName || this.agentName;
                    this.suggestEnabled = data.data.suggestEnabled ?? this.suggestEnabled;
                    this.messageMaxLength = data.data.messageMaxLength || this.messageMaxLength;
                    this.pageTitle = this.getPageTitle(this.currentView || this.defaultScene);
                    this.updateAllIcons();

                    const savedView = this.loadCurrentViewFromStorage();
                    if (savedView && this.isPersistableView(savedView) && savedView !== this.currentView) {
                        this.switchView(savedView);
                    } else if (!this.isPersistableView(this.currentView)) {
                        this.switchView(this.defaultScene || 'dashboard');
                    } else {
                        this.applyPersistedViewState();
                    }
                }
            } catch (e) {
                console.error(this.t('errors.load_scene_config_failed') + ':', e);
            }
        },

        async loadHistoryData() {
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                const response = await fetch(resolveAiAgentRoute(config.routes, 'history'), {
                    headers: {
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();
                if (data.success && data.data) {
                    this.historyItems = data.data;
                }
            } catch (e) {
                console.error(this.t('errors.load_history_failed') + ':', e);
            } finally {
                this.viewStates.history.dataLoaded = true;
            }
        },

        async loadToolsData() {
            if (this.viewStates.tools.dataLoaded) return;
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                const response = await fetch(resolveAiAgentRoute(config.routes, 'tools'), {
                    headers: {
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();
                if (data.success && data.data) {
                    this.toolsData = data.data;
                    // 默认展开第一个分类
                    const firstCategory = Object.keys(data.data)[0];
                    if (firstCategory) {
                        this.activeToolCategory = firstCategory;
                    }
                }
            } catch (e) {
                console.error(this.t('errors.load_tools_failed') + ':', e);
                this.toolsData = {};
            } finally {
                this.viewStates.tools.dataLoaded = true;
            }
        },

        async clearAllHistory() {
            this.showClearConfirm = true;
        },

        async confirmClearHistory() {
            this.showClearConfirm = false;
            this.clearingHistory = true;

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                const response = await fetch(resolveAiAgentRoute(config.routes, 'historyClear'), {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();
                if (data.success) {
                    this.historyItems = [];
                    this.conversations = { chat: [] };
                    this.conversationMessageIds = { chat: 0 };
                    this.conversationIds = { chat: null };
                    this.clientSessionIds = { chat: null };
                    this.ensureAllSceneState();
                    this.ensureAllClientSessionIds();
                    this.messages = [];
                    this.messageId = 0;
                    // 清除 localStorage 中的对话 ID
                    if (typeof localStorage !== 'undefined') {
                        localStorage.removeItem(AI_AGENT_CONFIG.STORAGE.CONVERSATION_IDS_KEY);
                        localStorage.removeItem(AI_AGENT_CONFIG.STORAGE.CLIENT_SESSION_IDS_KEY);
                    }
                } else {
                    alert(data.message || this.t('history.clear_failed'));
                }
            } catch (e) {
                console.error(this.t('errors.load_history_failed') + ':', e);
                alert(this.t('history.clear_retry'));
            } finally {
                this.clearingHistory = false;
            }
        },

        cancelClearHistory() {
            this.showClearConfirm = false;
        },

        async loadProviders() {
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                const response = await fetch(resolveAiAgentRoute(config.routes, 'providers'), {
                    headers: {
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();
                if (data.success && data.data) {
                    this.providers = data.data;
                }
            } catch (e) {
                console.error('加载提供商列表失败:', e);
            }
        },

        // 提供商切换时的处理
        onProviderChange() {
            const models = this.currentModels;
            const firstModel = Object.keys(models)[0];
            if (firstModel) {
                this.settings.aiModel = firstModel;
            }
            // 清空自定义端点，使用默认
            this.settings.apiEndpoint = '';
            // 保存设置
            this.saveSettings();
        },

        async loadSettingsData() {
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                const response = await fetch(resolveAiAgentRoute(config.routes, 'settings'), {
                    headers: {
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();
                if (data.success && data.data) {
            this.settings = {
                ...this.settings,
                responseLength: data.data.responseLength || this.settings.responseLength,
            };
                }
            } catch (e) {
                console.error(this.t('errors.load_settings_failed') + ':', e);
            } finally {
                this.viewStates.settings.dataLoaded = true;
            }
        },

        // ===== 新对话功能 =====
        markForceNewConversation(storageKey) {
            if (!storageKey) {
                return;
            }

            if (!this.forceNewConversation) {
                this.forceNewConversation = {};
            }

            this.forceNewConversation[storageKey] = true;
        },

        consumeForceNewConversation(storageKey) {
            if (!this.forceNewConversation?.[storageKey]) {
                return false;
            }

            delete this.forceNewConversation[storageKey];

            return true;
        },

        async refreshHistoryIfLoaded() {
            if (this.viewStates?.history?.loaded) {
                await this.loadHistoryData();
            }
        },

        startNewChat() {
            // 保存当前对话
            this.saveCurrentConversation();

            // 切换到 chat 场景
            this.currentView = 'chat';
            this.viewStates.chat.loaded = true;
            this.viewStates.chat.dataLoaded = true;
            this.pageTitle = this.getPageTitle('chat');

            // 清空当前对话和后端会话ID
            const sceneKey = 'chat';
            this.conversations[sceneKey] = [];
            this.conversationMessageIds[sceneKey] = 0;
            this.conversationIds[sceneKey] = null; // 清空后端会话ID
            this.clientSessionIds[sceneKey] = this.generateClientSessionId();
            this.removeConversationIdFromStorage(sceneKey); // 从 localStorage 移除
            this.markForceNewConversation(sceneKey);
            this.messages = [];
            this.messageId = 0;
            this.saveClientSessionIdsToStorage();

            // 显示欢迎消息
            if (this.sceneConfig[sceneKey]) {
                this.showWelcomeMessage(sceneKey);
            }
        },

        // ===== 为特定场景创建新的独立会话 =====
        startNewSceneChat(scene) {
            // 保存当前对话
            this.saveCurrentConversation();

            this.ensureSceneState(scene);

            // 切换到指定场景
            this.currentView = scene;
            this.viewStates[scene].loaded = true;
            this.viewStates[scene].dataLoaded = true;
            this.viewStates.chat.loaded = true;
            this.viewStates.chat.dataLoaded = true;

            // 从场景配置获取标题
            const sceneKey = this.getSceneKey(scene);
            const storageKey = this.getConversationStorageKey(scene);
            this.pageTitle = this.getPageTitle(scene);

            // 为该场景创建新的独立对话（清空现有对话和后端会话ID）
            this.conversations[storageKey] = [];
            this.conversationMessageIds[storageKey] = 0;
            this.conversationIds[storageKey] = null; // 清空后端会话ID，创建新会话
            this.clientSessionIds[storageKey] = this.generateClientSessionId();
            this.removeConversationIdFromStorage(storageKey); // 从 localStorage 移除
            this.markForceNewConversation(storageKey);
            this.messages = [];
            this.messageId = 0;
            this.saveClientSessionIdsToStorage();

            // 同步消息到当前视图
            this.syncMessagesToCurrentView();

            // 显示欢迎消息 - 闭包捕获 sceneKey / storageKey，防止快速切换场景时消息串到其他场景
            this.$nextTick(() => {
                // 只在当前视图仍然是目标场景时才显示欢迎消息
                if (this.currentView !== scene) return;
                // 直接检查 conversations[storageKey] 而非 this.messages，避免引用混淆
                if (this.conversations[storageKey].length === 0 && this.sceneConfig[sceneKey]) {
                    const welcomeMsg = {
                        id: ++this.conversationMessageIds[storageKey],
                        role: 'assistant',
                        content: this.sceneConfig[sceneKey].welcomeMessage || this.t('scenes.default_welcome'),
                        time: this.formatTime()
                    };
                    this.conversations[storageKey].push(welcomeMsg);
                    // 如果当前视图仍指向该场景，同步到 messages
                    if (this.currentView === scene) {
                        this.messages = this.conversations[storageKey];
                        this.messageId = this.conversationMessageIds[storageKey];
                    }
                }
            });
        },

        // ===== 快捷操作 =====
        quickStart(text, targetScene = 'chat') {
            if (!text || typeof text !== 'string') return;

            if (targetScene === 'chat') {
                this.startNewChat();
            } else {
                this.startNewSceneChat(targetScene);
            }

            this.userInput = text;
            setTimeout(() => this.sendMessage(), 100);
        },

        quickAsk(text) {
            if (!text || typeof text !== 'string') return;
            this.userInput = text;
            this.sendMessage();
        },

        sendConfirmationAction(action) {
            const pendingMessage = this.getLatestPendingConfirmationMessage();
            if (!pendingMessage) {
                return;
            }

            if (pendingMessage.confirmationSubmitting || pendingMessage.confirmationStatus === 'submitting') {
                return;
            }

            this.setPendingConfirmationSubmitting(true);
            this.sendMessage('', {
                ...(pendingMessage.confirmationContext || null),
                confirmationPayload: pendingMessage.confirmationPayload || null,
                confirmationAction: action === 'cancel' ? 'cancel' : 'confirm',
            });
        },

        hasPendingConfirmation() {
            return this.messages.some((msg) => {
                return msg.role === 'assistant' && this.isConfirmationPending(msg);
            });
        },
    };
}

export { createAiAgentViewModule };
