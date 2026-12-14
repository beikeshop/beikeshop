{{--
    AI Agent Sidebar Component
    左侧导航栏

    依赖：
    - x-data: aiAgentDrawer()
    - 状态: currentView
    - 方法: switchView()
--}}

<aside class="ai-agent-sidebar-compact">
    {{-- 品牌标识 --}}
    <div class="sidebar-brand-compact">
        <div class="brand-icon-compact" x-html="iconHtml"></div>
        <span class="brand-text-compact" x-text="agentName"></span>
    </div>

    {{-- 导航菜单 --}}
    <nav class="sidebar-nav-compact">
        <template x-for="item in navigationMenus" :key="item.key">
            <div>
                <template x-if="item.groupTitle">
                    <div class="nav-section-title-compact" x-text="item.groupTitle"></div>
                </template>

                <button
                    @click="handleNavigationItem(item)"
                    class="nav-item-compact"
                    :class="{ 'active': currentView === item.target }"
                    :title="item.description || item.title"
                >
                    <span x-html="renderNavIcon(item.icon)"></span>
                    <span x-text="item.title"></span>
                </button>
            </div>
        </template>
    </nav>
</aside>
