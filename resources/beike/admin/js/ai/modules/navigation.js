/**
 * AI Agent Widget 模块：navigation
 * 说明：由原 ai-agent-widget.js 拆分，保持行为不变。
 */

function createAiAgentNavigationModule() {
    return {
// ===== 清理方法 =====
        destroy() {
            if (this._eventHandlers.keyDown) {
                document.removeEventListener('keydown', this._eventHandlers.keyDown);
            }
            if (this._eventHandlers.resize) {
                window.removeEventListener('resize', this._eventHandlers.resize);
            }
            if (this._eventHandlers.agentChanged) {
                window.removeEventListener('agent-changed', this._eventHandlers.agentChanged);
            }
            if (this._eventHandlers.dynamicActionClick) {
                document.removeEventListener('click', this._eventHandlers.dynamicActionClick);
            }
            // 清空引用
            this._eventHandlers.keyDown = null;
            this._eventHandlers.resize = null;
            this._eventHandlers.agentChanged = null;
            this._eventHandlers.dynamicActionClick = null;
        },

        getMenuConfig(view) {
            return this.navigationMenus.find((item) => item.target === view || item.key === view) || null;
        },

        getPageTitle(view) {
            const menuConfig = this.getMenuConfig(view);
            if (menuConfig && menuConfig.title) {
                return menuConfig.title;
            }

            const sceneKey = this.getSceneKey(view);
            if (this.sceneConfig[sceneKey] && this.sceneConfig[sceneKey].title) {
                return this.sceneConfig[sceneKey].title;
            }

            return this.t('common.home');
        },

        handleNavigationItem(item) {
            if (!item || !item.target) {
                return;
            }

            if (item.action === 'newChat') {
                this.startNewChat();
                return;
            }

            if (item.action === 'scene') {
                this.switchView(item.target);
                return;
            }

            this.switchView(item.target);
        },

        renderNavIcon(icon) {
            const icons = {
                house: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M8.707 1.5a1 1 0 0 0-1.414 0L.646 8.146a.5.5 0 0 0 .708.708L8 2.207l6.646 6.647a.5.5 0 0 0 .708-.708L13 5.793V2.5a.5.5 0 0 0-.5-.5h-1a.5.5 0 0 0-.5.5v1.293L8.707 1.5Z"/><path d="m8 3.293 6 6V13.5a1.5 1.5 0 0 1-1.5 1.5h-9A1.5 1.5 0 0 1 2 13.5V9.293l6-6Z"/></svg>',
                plus: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>',
                cart: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5zM3.102 4l1.313 7h8.17l1.313-7H3.102zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>',
                people: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M7 14s-1 0-1-1 1-4 5-4 5 3 5 4-1 1-1 1H7Zm4-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-5.784 6A2.238 2.238 0 0 1 5 13c0-1.355.68-2.75 1.936-3.72A6.325 6.325 0 0 0 5 9c-4 0-5 3-5 4s1 1 1 1h4.216ZM4.5 8a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/></svg>',
                box: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M8.186 1.113a.5.5 0 0 0-.372 0L1.846 3.5 8 5.869 14.154 3.5 8.186 1.113zM15 4.239l-6.5 2.6v7.922l6.5-2.6V4.24zM7.5 14.762V6.838L1 4.239v7.923l6.5 2.6z"/></svg>',
                clock: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M8.515 1.019A7 7 0 0 0 8 1V0a8 8 0 0 1 .589.022l-.074.997zm2.004.45a7.003 7.003 0 0 0-.985-.299l.219-.976c.383.086.76.2 1.126.342l-.36.933zm1.37.71a7.01 7.01 0 0 0-.439-.27l.493-.87a8.025 8.025 0 0 1 .979.654l-.615.789a6.996 6.996 0 0 0-.418-.302zm1.834 1.79a6.99 6.99 0 0 0-.653-.796l.724-.69c.27.285.52.59.747.91l-.818.576zm.744 1.352a7.08 7.08 0 0 0-.214-.468l.893-.45a7.976 7.976 0 0 1 .45 1.088l-.95.313a7.023 7.023 0 0 0-.179-.483zm.53 2.507a6.991 6.991 0 0 0-.1-1.025l.985-.17c.067.386.106.778.116 1.17l-1 .025zm-.131 1.538c.033-.17.06-.339.081-.51l.993.123a7.957 7.957 0 0 1-.23 1.155l-.964-.267c.046-.165.086-.332.12-.501zm-.952 2.379c.184-.29.346-.594.486-.908l.914.405c-.16.36-.345.706-.555 1.038l-.845-.535zm-.964 1.205c.122-.122.239-.248.35-.378l.758.653a8.073 8.073 0 0 1-.401.432l-.707-.707z"/><path d="M8 1a7 7 0 1 0 4.95 11.95l.707.707A8.001 8.001 0 1 1 8 0v1z"/><path d="M7.5 3a.5.5 0 0 1 .5.5v5.21l3.248 1.856a.5.5 0 0 1-.496.868l-3.5-2A.5.5 0 0 1 7 9V3.5a.5.5 0 0 1 .5-.5z"/></svg>',
                gear: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M8 4.754a3.246 3.246 0 1 0 0 6.492 3.246 3.246 0 0 0 0-6.492zM5.754 8a2.246 2.246 0 1 1 4.492 0 2.246 2.246 0 0 1-4.492 0z"/><path d="M9.796 1.343c-.527-1.79-3.065-1.79-3.592 0l-.094.319a.873.873 0 0 1-1.255.52l-.292-.16c-1.64-.892-3.433.902-2.54 2.541l.159.292a.873.873 0 0 1-.52 1.255l-.319.094c-1.79.527-1.79 3.065 0 3.592l.319.094a.873.873 0 0 1 .52 1.255l-.16.292c-.892 1.64.901 3.434 2.541 2.54l.292-.159a.873.873 0 0 1 1.255.52l.094.319c.527 1.79 3.065 1.79 3.592 0l.094-.319a.873.873 0 0 1 1.255-.52l.292.16c1.64.893 3.434-.902 2.54-2.541l-.159-.292a.873.873 0 0 1 .52-1.255l.319-.094c1.79-.527 1.79-3.065 0-3.592l-.319-.094a.873.873 0 0 1-.52-1.255l.16-.292c.893-1.64-.902-3.433-2.541-2.54l-.292.159a.873.873 0 0 1-1.255-.52l-.094-.319z"/></svg>',
                wrench: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>',
            };

            return icons[icon] || icons.house;
        },

        getSceneViews() {
            return this.navigationMenus
                .filter((item) => item.action === 'scene' && item.target)
                .map((item) => item.target)
                .filter((target, index, items) => items.indexOf(target) === index);
        },

        getChatViews() {
            return ['chat', ...this.getSceneViews()];
        },

        isChatView(view) {
            return this.getChatViews().includes(view);
        },

        isFeatureAgentView(view) {
            return this.getSceneViews().includes(view);
        },

        showHeaderNewChatButton() {
            return this.isFeatureAgentView(this.currentView);
        },

        toggleSidebarCollapsed() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            this.saveSidebarCollapsedToStorage();
        },

        handleHeaderNewChat() {
            if (this.isFeatureAgentView(this.currentView)) {
                this.startNewSceneChat(this.currentView);
                return;
            }

            if (this.currentView === 'chat') {
                this.startNewChat();
            }
        },

        hasLoadedChatView() {
            return this.getChatViews().some((view) => this.viewStates[view]?.loaded);
        },

        ensureSceneState(sceneKey) {
            if (!sceneKey) {
                return;
            }

            const storageKey = typeof this.getConversationStorageKey === 'function'
                ? this.getConversationStorageKey(sceneKey)
                : (sceneKey === 'dashboard' ? 'chat' : sceneKey);

            if (!Array.isArray(this.conversations[storageKey])) {
                this.conversations[storageKey] = [];
            }

            if (typeof this.conversationMessageIds[storageKey] !== 'number') {
                this.conversationMessageIds[storageKey] = 0;
            }

            if (!Object.prototype.hasOwnProperty.call(this.conversationIds, storageKey)) {
                this.conversationIds[storageKey] = null;
            }

            if (!Object.prototype.hasOwnProperty.call(this.clientSessionIds, storageKey)) {
                this.clientSessionIds[storageKey] = null;
            }

            if (!Object.prototype.hasOwnProperty.call(this.loadingByScene, storageKey)) {
                this.loadingByScene[storageKey] = false;
            }

            if (!this.viewStates[sceneKey]) {
                this.viewStates[sceneKey] = { loaded: false, dataLoaded: false };
            }
        },

        ensureAllSceneState() {
            this.getChatViews().forEach((sceneKey) => {
                this.ensureSceneState(sceneKey);
            });
        },

        getSceneHandle(sceneKey) {
            if (sceneKey === 'chat' || sceneKey === 'dashboard') {
                return this.sceneConfig.chat?.agentScene || this.currentAgent || 'admin';
            }

            return this.sceneConfig[sceneKey]?.agentScene || sceneKey;
        },

        getAgentHandleToViewMap() {
            const map = {
                admin: 'chat',
                chat: 'chat',
                'order-analysis': 'orders',
                'customer-insight': 'customers',
                'product-catalog': 'products',
            };

            Object.entries(this.sceneConfig || {}).forEach(([sceneKey, scene]) => {
                if (!scene || typeof scene !== 'object') {
                    return;
                }

                const agentScene = typeof scene.agentScene === 'string' && scene.agentScene
                    ? scene.agentScene
                    : sceneKey;

                map[agentScene] = sceneKey === 'dashboard' ? 'chat' : sceneKey;
            });

            return map;
        },

        getViewForAgentScene(agentScene) {
            const normalized = String(agentScene || '').trim();
            if (!normalized) {
                return 'chat';
            }

            const mappedView = this.getAgentHandleToViewMap()[normalized];
            if (mappedView) {
                return mappedView;
            }

            if (this.isChatView(normalized)) {
                return normalized;
            }

            return null;
        },
    };
}

export { createAiAgentNavigationModule };
