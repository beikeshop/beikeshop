import { resolveInitialCurrentView, resolveInitialPageTitle } from '../widget-helpers';
import { AiChatI18n } from '../i18n';

/**
 * AI Agent Widget 模块：state
 * 说明：由原 ai-agent-widget.js 拆分，保持行为不变。
 */

function createAiAgentState(config) {
    const initialView = typeof resolveInitialCurrentView === 'function'
        ? resolveInitialCurrentView(config)
        : (config.defaults?.defaultScene || 'dashboard');
    const initialPageTitle = typeof resolveInitialPageTitle === 'function'
        ? resolveInitialPageTitle(config, initialView)
        : (typeof AiChatI18n !== 'undefined' ? AiChatI18n.t('common.home') : 'Home');

    return {
// ===== 状态管理 =====
        isOpen: false,
        currentView: initialView,
        currentAgent: 'admin',
        pageTitle: initialPageTitle,
        userInput: '',
        loadingByScene: {},
        hasUnread: false,
        messageId: 0,
        // 事件处理器引用（用于清理）
        _eventHandlers: {
            keyDown: null,
            resize: null,
            agentChanged: null,
            dynamicActionClick: null,
        },
        // 场景配置（从后端API加载）
        sceneConfig: config.defaults?.scenes || {},
        navigationMenus: config.defaults?.navigation || [],
        toolsData: {},
        activeToolCategory: null,
        defaultScene: config.defaults?.defaultScene || 'dashboard',
        iconUrl: '',
        historyItems: [],
        loadingHistoryChatId: null,
        _backendRestorePromise: null,
        _sceneConfigLoadPromise: null,
        _unreadPromise: null,
        _initialized: false,
        clearingHistory: false,
        showClearConfirm: false,
        sidebarCollapsed: false,
        agentName: 'Beike AI',
        suggestEnabled: true,
        messageMaxLength: 500,
        // 每个场景的独立对话
        conversations: {
            chat: []
        },
        // 每个场景的消息ID计数器
        conversationMessageIds: {
            chat: 0
        },
        // 每个场景的后端会话ID
        conversationIds: {
            chat: null
        },
        clientSessionIds: {
            chat: null
        },
        // 用户点击「新会话」后，下一条消息需 force_new 以跳过后端自动续接
        forceNewConversation: {},
        settings: {
            responseLength: 'balanced',
        },
        settingsSaveStatus: '',
        messageRenderer: null,

        t(key, replacements = {}) {
            return typeof AiChatI18n !== 'undefined' ? AiChatI18n.t(key, replacements) : key;
        },

        // AI 提供商列表及可用模型
        providers: {},

        // 计算属性：当前提供商的模型列表
        get currentModels() {
            const provider = this.providers[this.settings.aiProvider];
            if (!provider || !provider.models) return {};
            return provider.models;
        },

        // 计算属性：图标 HTML（上传的图标或 fallback SVG）
        get iconHtml() {
            if (this.iconUrl) {
                return `<img src="${this.iconUrl}" style="width:24px;height:24px;object-fit:contain;border-radius:4px;" alt="AI Agent">`;
            }
            return `<img src="image/beikeshop_ai_logo.png" alt="AI Agent Icon" style="width:38px;height:38px;object-fit:contain;border-radius:4px;" class="ai-agent-icon">`;
        },

        // 图标 HTML（小尺寸，用于头像等）
        get iconHtmlSmall() {
            if (this.iconUrl) {
                return `<img src="${this.iconUrl}" style="width:100%;height:100%;object-fit:contain;border-radius:inherit;" alt="AI Agent">`;
            }
            return `<img src="image/beikeshop_ai_logo.png" style="width:100%;height:100%;object-fit:contain;border-radius:inherit;" alt="AI Agent Icon" class="ai-agent-icon">`;
        },

        // 图标 HTML（欢迎页大尺寸）
        get iconHtmlLarge() {
            if (this.iconUrl) {
                return `<img src="${this.iconUrl}" style="width:32px;height:32px;object-fit:contain;border-radius:6px;" alt="AI Agent">`;
            }
            return `<img src="image/beikeshop_ai_logo.png" style="width:32px;height:32px;object-fit:contain;border-radius:6px;" alt="AI Agent Icon" class="ai-agent-icon">`;
        },

        // 更新浮动按钮图标
        updateAllIcons() {
            // 更新浮动按钮图标
            const floatIcon = document.getElementById('ai-float-icon-container');
            if (floatIcon && this.iconUrl) {
                floatIcon.innerHTML = `<img src="${this.iconUrl}" style="width:38px;height:38px;object-fit:contain;border-radius:4px;" alt="AI Agent">`;
            }
        },

        // 视图加载状态（按需加载）
        viewStates: {
            dashboard: { loaded: true, dataLoaded: true },
            chat: { loaded: false, dataLoaded: false },
            history: { loaded: false, dataLoaded: false },
            settings: { loaded: false, dataLoaded: false },
            tools: { loaded: false, dataLoaded: false }
        },
        viewLoadPromises: {
            history: null,
            settings: null,
            tools: null
        },
        hasWarmedSystemViews: false,

        // 当前场景的消息列表（从 conversations 同步）
        messages: [],
    };
}

export { createAiAgentState };
