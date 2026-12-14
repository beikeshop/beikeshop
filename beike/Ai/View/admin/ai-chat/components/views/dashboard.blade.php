{{--
    AI Agent Dashboard View Component
    首页视图

    依赖：
    - x-data: aiAgentDrawer()
    - 方法: switchView(), quickStart()
--}}

<div x-show="currentView === 'dashboard'" x-cloak class="view-dashboard">
    {{-- 欢迎区域 --}}
    <div class="dashboard-welcome-compact">
        <div class="welcome-badge" x-text="agentName"></div>
        <h1 class="welcome-title">{!! __('admin.ai.ui.dashboard.welcome_title') !!}</h1>
        <p class="welcome-subtitle">{{ __('admin.ai.ui.dashboard.welcome_subtitle') }}</p>
    </div>

    {{-- 搜索框 --}}
    <div class="dashboard-search-compact">
        <div class="search-box-compact" @click="switchView('chat')">
            <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
            </svg>
            <span class="search-placeholder">{{ __('admin.ai.ui.dashboard.search_placeholder') }}</span>
            <span class="search-shortcut">⌘K</span>
        </div>
    </div>

    {{-- 功能卡片网格 --}}
    <div class="feature-cards-grid">
        <div class="feature-card" @click="quickStart(@js(__('admin.ai.ui.dashboard.cards.orders_process.prompt')), 'orders')">
            <div class="feature-icon" style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M0 0h1v15h15v1H0V0zm10 3.5a.5.5 0 0 1 .5-.5h4a.5.5 0 0 1 .5.5v4a.5.5 0 0 1-1 0V4h-3.5a.5.5 0 0 1-.5-.5z"/>
                </svg>
            </div>
            <h3>{{ __('admin.ai.ui.dashboard.cards.orders_process.title') }}</h3>
            <p>{{ __('admin.ai.ui.dashboard.cards.orders_process.desc') }}</p>
        </div>

        <div class="feature-card" @click="quickStart(@js(__('admin.ai.ui.dashboard.cards.orders_analysis.prompt')), 'orders')">
            <div class="feature-icon" style="background: rgba(239, 68, 68, 0.1); color: #ef4444;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M8 16a2 2 0 0 0 2-2H6a2 2 0 0 0 2 2zM8 1.918l-.797.161A4.002 4.002 0 0 0 4 6c0 .628-.134 2.197-.459 3.742-.16.767-.376 1.566-.663 2.258h10.244c-.287-.692-.502-1.49-.663-2.258C12.134 8.197 12 6.628 12 6a4.002 4.002 0 0 0-3.203-3.92L8 1.917zM14.22 12c.223.447.481.801.78 1H1c.299-.199.557-.553.78-1C2.68 10.2 3 6.88 3 6c0-2.42 1.72-4.44 4.005-4.901a1 1 0 1 1 1.99 0A5.002 5.002 0 0 1 13 6c0 .88.32 4.2 1.22 6z"/>
                </svg>
            </div>
            <h3>{{ __('admin.ai.ui.dashboard.cards.orders_analysis.title') }}</h3>
            <p>{{ __('admin.ai.ui.dashboard.cards.orders_analysis.desc') }}</p>
        </div>

        <div class="feature-card" @click="quickStart(@js(__('admin.ai.ui.dashboard.cards.customers.prompt')), 'customers')">
            <div class="feature-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M7 14s-1 0-1-1 1-4 5-4 5 3 5 4-1 1-1 1H7Zm4-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-5.784 6A2.238 2.238 0 0 1 5 13c0-1.355.68-2.75 1.936-3.72A6.325 6.325 0 0 0 5 9c-4 0-5 3-5 4s1 1 1 1h4.216ZM4.5 8a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/>
                </svg>
            </div>
            <h3>{{ __('admin.ai.ui.dashboard.cards.customers.title') }}</h3>
            <p>{{ __('admin.ai.ui.dashboard.cards.customers.desc') }}</p>
        </div>

        <div class="feature-card" @click="quickStart(@js(__('admin.ai.ui.dashboard.cards.products.prompt')), 'products')">
            <div class="feature-icon" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M15.502 1.94a.5.5 0 0 1 0 .706L14.459 3.69l-2-2L13.502.646a.5.5 0 0 1 .707 0l1.293 1.293zm-1.75 2.456-2-2L4.939 9.21a.5.5 0 0 0-.121.196l-.805 2.414a.25.25 0 0 0 .316.316l2.414-.805a.5.5 0 0 0 .196-.12l6.813-6.814z"/>
                    <path fill-rule="evenodd" d="M1 13.5A1.5 1.5 0 0 0 2.5 15h11a1.5 1.5 0 0 0 1.5-1.5v-6a.5.5 0 0 0-1 0v6a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11a.5.5 0 0 1 .5-.5H9a.5.5 0 0 0 0-1H2.5A1.5 1.5 0 0 0 1 2.5v11z"/>
                </svg>
            </div>
            <h3>{{ __('admin.ai.ui.dashboard.cards.products.title') }}</h3>
            <p>{{ __('admin.ai.ui.dashboard.cards.products.desc') }}</p>
        </div>
    </div>

    {{-- 洞察横幅 --}}
    <div class="insight-banner">
        <div class="insight-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                <path d="M0 0h1v15h15v1H0V0zm10 3.5a.5.5 0 0 1 .5-.5h4a.5.5 0 0 1 .5.5v4a.5.5 0 0 1-1 0V4h-3.5a.5.5 0 0 1-.5-.5z"/>
            </svg>
        </div>
        <div class="insight-content">
            <span class="insight-label">{{ __('admin.ai.ui.dashboard.insight_label') }}</span>
            <span class="insight-text">
                {{ $conversionInsight['prefix'] }}
                @if (! empty($conversionInsight['highlight']))
                    <strong>{{ $conversionInsight['highlight'] }}</strong>
                @endif
                {{ $conversionInsight['suffix'] }}
            </span>
        </div>
    </div>
</div>
