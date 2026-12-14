{{--
    AI Agent Header Component
    顶部标题栏
--}}

<header class="ai-agent-drawer-header">
    <div class="drawer-header-side drawer-header-side--left">
        <div class="drawer-toolbar">
            <button
                @click="toggleSidebarCollapsed()"
                class="drawer-icon-btn"
                type="button"
                :aria-label="sidebarCollapsed ? t('aria.show_menu') : t('aria.hide_menu')"
                :title="sidebarCollapsed ? t('aria.show_menu') : t('aria.hide_menu')"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="9" y1="3" x2="9" y2="21"></line>
                </svg>
            </button>
            <button
                x-show="showHeaderNewChatButton()"
                x-cloak
                @click="handleHeaderNewChat()"
                class="drawer-icon-btn"
                type="button"
                :aria-label="t('aria.new_chat')"
                :title="t('aria.new_chat')"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20h9"></path>
                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                </svg>
            </button>
        </div>
    </div>
    <h2 class="drawer-title" x-text="pageTitle"></h2>
    <div class="drawer-header-side drawer-header-side--right">
        <button @click="closeDrawer()" class="drawer-close-btn" :aria-label="t('aria.close')">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z"/>
            </svg>
        </button>
    </div>
</header>
