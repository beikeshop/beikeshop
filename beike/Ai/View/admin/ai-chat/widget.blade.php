{{--
    AI Agent Drawer Widget - Main View
    AI Agent 抽屉式助手主视图

    版本: 2.0.1 (重构版)
    作者: BeikeShop Team
    描述: 组装层 - 仅负责组合各个组件，不包含具体实现

    重构说明:
    - CSS 已提取到: resources/beike/admin/css/ai-agent-widget.scss
    - JS 已提取到: resources/beike/admin/js/ai/ai-agent-widget.js
    - HTML 已拆分为各个组件，位于 components/ 目录
    - 实现了按需加载策略，视图仅在首次访问时渲染
--}}

@php
    $aiWidgetDefaults = app(\Beike\Ai\Support\AiUiConfig::class)->getSceneConfig();
    $aiFieldLabels = app(\Beike\Ai\Support\AiFieldLabels::class)->toClientDictionary();
    $aiChatI18n = app(\Beike\Ai\Support\AiChatI18n::class)->forClient();
    $aiConversationMessagesBase = str_replace('/0/messages', '', admin_route('ai.conversation.messages', ['conversationId' => 0]));
@endphp

{{-- 内联关键 CSS，确保按钮始终显示（外部 CSS 加载前的最小样式） --}}
<style>
.ai-agent-widget{font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;pointer-events:none;position:fixed;right:0;top:0;z-index:1051}
.ai-agent-float-btn{align-items:center;background:linear-gradient(135deg,#ff783f,#e86a3a);border:none;border-radius:50% 0 0 50%;box-shadow:-4px 4px 20px rgba(255,120,63,.35);color:#fff;cursor:pointer;display:flex;height:56px;justify-content:center;pointer-events:auto;position:fixed;right:0;top:50%;transform:translateY(-50%);transition:all .35s cubic-bezier(.16,1,.3,1);width:56px;z-index:1052}
.ai-agent-float-btn:hover{box-shadow:-6px 6px 24px rgba(255,120,63,.45);transform:translateY(-50%) translateX(-4px)}
.ai-agent-pulse{animation:radar-pulse 2s ease-out infinite;background:transparent;border:2px solid rgba(255,120,63,.4);border-radius:50% 0 0 50%;height:100%;pointer-events:none;position:absolute;width:100%}
.ai-agent-pulse-delay-1{animation-delay:.5s}
.ai-agent-pulse-delay-2{animation-delay:1s}
@keyframes radar-pulse{0%{border-color:rgba(255,120,63,.6);opacity:.8;transform:scale(1)}to{border-color:rgba(255,120,63,0);opacity:0;transform:scale(1.8)}}
.ai-agent-float-icon{align-items:center;display:flex;justify-content:center;position:relative;z-index:1}
.ai-agent-badge{animation:pulse-badge 2s ease-in-out infinite;background:#ef4444;border:2px solid #fff;border-radius:50%;height:10px;left:8px;position:absolute;top:8px;width:10px;z-index:2}
@keyframes pulse-badge{0%,to{opacity:1;transform:scale(1)}50%{opacity:.9;transform:scale(1.25)}}
[x-cloak]{display:none!important}
</style>

{{-- 浮动按钮 - 独立于 Alpine.js 组件，确保始终显示 --}}
@include('ai::admin.ai-chat.components.float-button')

{{-- Alpine.js 组件 - 抽屉内容 --}}
<div x-data="aiAgentDrawer()" x-init="init(); $watch('isOpen', value => value && warmSystemViews())" class="ai-agent-widget" data-version="2.0.1-refactored">
    {{-- Fallback if Alpine.js not loaded --}}
    <div x-cloak x-show="false" class="alpine-check"></div>

    {{-- 遮罩层 --}}
    @include('ai::admin.ai-chat.components.backdrop')

    {{-- 抽屉面板 --}}
    <div
        x-show="isOpen"
        x-cloak
        x-transition:enter="transform transition ease-out duration-350"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transform transition ease-in duration-250"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="ai-agent-drawer"
        role="dialog"
        aria-modal="true"
        aria-label="{{ __('admin.ai.ui.aria.drawer') }}"
        @keydown.escape.window="closeDrawer()"
        @click.capture="handleChatDynamicClick($event)"
    >
        {{-- 抽屉内部布局 --}}
        <div class="ai-agent-drawer-inner" :class="{ 'sidebar-collapsed': sidebarCollapsed }">
            {{-- 左侧导航栏 --}}
            @include('ai::admin.ai-chat.components.sidebar')

            {{-- 主内容区 --}}
            <main class="ai-agent-main-content">
                {{-- 顶部标题栏 --}}
                @include('ai::admin.ai-chat.components.header')

                {{-- 视图容器 - 按需加载 --}}
                <div class="ai-agent-views">
                    {{-- Dashboard: 始终加载 --}}
                    @include('ai::admin.ai-chat.components.views.dashboard')

                    {{-- Chat 视图 - 用于所有聊天类场景 (chat, orders, customers, products) --}}
                    <template x-if="hasLoadedChatView()">
                        @include('ai::admin.ai-chat.components.views.chat')
                    </template>

                    {{-- History: 首次访问时渲染 --}}
                    <template x-if="viewStates.history.loaded">
                        @include('ai::admin.ai-chat.components.views.history')
                    </template>

                    {{-- Settings: 首次访问时渲染 --}}
                    <template x-if="viewStates.settings.loaded">
                        @include('ai::admin.ai-chat.components.views.settings')
                    </template>

                    {{-- Tools: 首次访问时渲染 --}}
                    <template x-if="viewStates.tools.loaded">
                        @include('ai::admin.ai-chat.components.views.tools')
                    </template>
                </div>
            </main>
        </div>
    </div>
</div>

{{-- 引入独立资源文件 - 直接加载，因为组件在 body 底部，@push 无法影响到 head 中的 @stack --}}
<link rel="stylesheet" href="{{ mix('build/beike/admin/css/ai-agent-widget.css') }}">
<script src="{{ mix('build/beike/admin/js/ai-agent-widget.js') }}"></script>

{{-- 传递路由配置给 JS --}}
<script id="ai-agent-config" type="application/json">
{
    "routes": {
        "send": "{{ admin_route('ai.chat.send') }}",
        "stream": "{{ admin_route('ai.chat.stream') }}",
        "notifications": "{{ admin_route('ai.notifications') }}",
        "sceneConfig": "{{ admin_route('ai.scene-config') }}",
        "bootstrap": "{{ admin_route('ai.bootstrap') }}",
        "history": "{{ admin_route('ai.history') }}",
        "historyClear": "{{ admin_route('ai.history.clear') }}",
        "conversationMessages": @json($aiConversationMessagesBase),
        "providers": "{{ admin_route('ai.widget.providers') }}",
        "settings": "{{ admin_route('ai.widget.settings.get') }}",
        "saveSettings": "{{ admin_route('ai.widget.settings.save') }}",
        "tools": "{{ admin_route('ai.tools') }}"
    },
    "fieldLabels": @json($aiFieldLabels),
    "i18n": @json($aiChatI18n),
    "defaults": @json($aiWidgetDefaults)
}
</script>

{{-- 内联备用定义 - 确保 Alpine.js 初始化时函数已存在 --}}
<script>
    const aiAgentBootstrapConfig = (() => {
        const el = document.getElementById('ai-agent-config');
        if (!el || !el.textContent) {
            return {};
        }

        try {
            return JSON.parse(el.textContent);
        } catch (e) {
            return {};
        }
    })();

    if (typeof window.aiAgentDrawer !== 'function') {
        window.aiAgentDrawer = function() {
            const fallbackNavigation = aiAgentBootstrapConfig.defaults?.navigation || [];
            const fallbackDefaultScene = aiAgentBootstrapConfig.defaults?.defaultScene || 'dashboard';

            return {
                isOpen: false,
                currentView: fallbackDefaultScene,
                currentAgent: 'admin',
                pageTitle: aiAgentBootstrapConfig.i18n?.common?.home || 'Home',
                navigationMenus: fallbackNavigation,
                userInput: '',
                loadingByScene: {},
                isCurrentSceneLoading() { return false; },
                hasUnread: false,
                messages: [],
                messageId: 0,
                historyItems: [],
                loadingHistoryChatId: null,
                iconUrl: '',
                get iconHtml() { return ''; },
                get iconHtmlSmall() { return ''; },
                get iconHtmlLarge() { return ''; },
                settings: { responseLength: 'balanced' },
                settingsSaveStatus: '',
                providers: {},
                get currentModels() {
                    const provider = this.providers[this.settings.aiProvider];
                    if (!provider || !provider.models) return {};
                    return provider.models;
                },
                viewStates: {
                    dashboard: { loaded: true, dataLoaded: true },
                    chat: { loaded: false, dataLoaded: false },
                    history: { loaded: false, dataLoaded: false },
                    settings: { loaded: false, dataLoaded: false },
                    tools: { loaded: false, dataLoaded: false }
                },
                init() {},
                toggleDrawer() {},
                openDrawer() {},
                closeDrawer() {},
                getPageTitle(view) {
                    const item = this.navigationMenus.find(menu => menu.target === view || menu.key === view);
                    return item ? item.title : (aiAgentBootstrapConfig.i18n?.common?.home || 'Home');
                },
                handleNavigationItem(item) {
                    if (!item) return;
                    if (item.action === 'newChat') {
                        this.startNewChat();
                    } else if (item.action === 'scene') {
                        this.switchView(item.target);
                    } else {
                        this.switchView(item.target);
                    }
                },
                renderNavIcon() { return ''; },
                getSceneViews() {
                    return this.navigationMenus
                        .filter(item => item.action === 'scene' && item.target)
                        .map(item => item.target)
                        .filter((target, index, items) => items.indexOf(target) === index);
                },
                isChatView(view) {
                    return ['chat', ...this.getSceneViews()].includes(view);
                },
                hasLoadedChatView() {
                    return ['chat', ...this.getSceneViews()].some(view => this.viewStates[view]?.loaded);
                },
                switchView(view) {
                    if (!this.viewStates[view]) {
                        this.viewStates[view] = { loaded: false, dataLoaded: false };
                    }
                    if (this.viewStates[view]) {
                        this.viewStates[view].loaded = true;
                    }
                    this.currentView = view;
                    this.pageTitle = this.getPageTitle(view);
                },
                onProviderChange() {},
                loadViewData(view) {
                    if (this.viewStates[view]) {
                        this.viewStates[view].dataLoaded = true;
                    }
                },
                async loadHistoryData() {},
                async loadSettingsData() {},
                async loadProviders() {},
                async loadToolsData() {},
                activeToolCategory: null,
                quickStart(text) {},
                quickAsk(text) {},
                handleEnter(e) {},
                async sendMessage() {},
                renderContent(content) { return content; },
                copyMessage(content) {},
                scrollToBottom() {},
                formatTime() { return ''; },
                loadSettings() {},
                saveSettings() {},
                checkUnread() {},
                loadChat(item) {},
                adjustButtonPosition() {}
            };
        };
    }

    // 浮动按钮事件绑定
    document.addEventListener('DOMContentLoaded', function() {
        var btn = document.getElementById('ai-agent-float-btn');
        var drawer = document.querySelector('.ai-agent-drawer');
        var backdrop = document.querySelector('.ai-agent-backdrop');

        if (btn && drawer) {
            btn.addEventListener('click', function() {
                drawer.style.display = 'flex';
                if (backdrop) backdrop.style.display = 'block';
                btn.style.display = 'none';

                // 如果 Alpine.js 已加载，同步状态
                if (typeof Alpine !== 'undefined') {
                    var widget = Alpine.$data(drawer);
                    if (widget) {
                        widget.isOpen = true;
                    }
                }
            });
        }

        // 点击遮罩层关闭
        if (backdrop && drawer && btn) {
            backdrop.addEventListener('click', function() {
                drawer.style.display = 'none';
                backdrop.style.display = 'none';
                btn.style.display = 'flex';
            });
        }
    });
</script>
