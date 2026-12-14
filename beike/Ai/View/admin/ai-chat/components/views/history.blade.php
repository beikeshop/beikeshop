{{--
    AI Agent History View Component
    历史记录视图
--}}

<div x-show="currentView === 'history'" x-cloak class="view-history">
    <div x-show="!viewStates.history.dataLoaded" class="history-skeleton">
        <div class="skeleton-item"></div>
        <div class="skeleton-item"></div>
        <div class="skeleton-item"></div>
    </div>

    <div x-show="viewStates.history.dataLoaded" class="history-view-content">
        <div class="history-actions" x-show="historyItems.length > 0">
            <button @click="clearAllHistory" class="clear-all-btn" :disabled="clearingHistory">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    <line x1="10" y1="11" x2="10" y2="17"/>
                    <line x1="14" y1="11" x2="14" y2="17"/>
                </svg>
                <span x-text="clearingHistory ? t('history.clearing') : t('history.clear_all')"></span>
            </button>
        </div>

        <div x-show="historyItems.length === 0" class="history-empty">
            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/>
                <polyline points="12,6 12,12 16,14"/>
            </svg>
            <p x-text="t('history.empty')"></p>
        </div>

        <div x-show="historyItems.length > 0" class="history-list">
            <template x-for="(item, index) in historyItems" :key="item.history_key || item.id || index">
                <div
                    class="history-item"
                    :class="{ 'is-loading': loadingHistoryChatId === (item.history_key || item.id) }"
                    @click="loadChat(item)"
                >
                    <div class="history-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect x="4" y="5" width="16" height="12" rx="3"/>
                            <path d="M8 10c0-1 1-2 2-2s2 1 2 2" stroke-linecap="round"/>
                            <path d="M12 10c0-1 1-2 2-2s2 1 2 2" stroke-linecap="round"/>
                            <path d="M9 14c1.5 1.5 4.5 1.5 6 0" stroke-linecap="round"/>
                            <circle cx="12" cy="3" r="1.5" fill="currentColor"/>
                            <path d="M12 4.5V5" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div class="history-content">
                        <h4 x-text="item.title"></h4>
                        <p x-text="item.preview"></p>
                    </div>
                    <div class="history-meta">
                        <span x-show="loadingHistoryChatId !== (item.history_key || item.id)" x-text="item.time"></span>
                        <span x-show="loadingHistoryChatId === (item.history_key || item.id)" class="history-item-loading" x-text="t('common.loading')"></span>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div x-show="showClearConfirm" x-cloak class="ai-confirm-overlay" @click.self="cancelClearHistory">
        <div class="ai-confirm-dialog">
            <div class="ai-confirm-header">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="ai-confirm-icon">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                    <line x1="12" y1="9" x2="12" y2="13"/>
                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
                <h3 class="ai-confirm-title" x-text="t('history.confirm_title')"></h3>
            </div>
            <div class="ai-confirm-body">
                <p x-text="t('history.confirm_message')"></p>
            </div>
            <div class="ai-confirm-footer">
                <button @click="cancelClearHistory" class="ai-confirm-btn ai-confirm-cancel" x-text="t('common.cancel')"></button>
                <button @click="confirmClearHistory" class="ai-confirm-btn ai-confirm-ok" :disabled="clearingHistory">
                    <span x-show="!clearingHistory" x-text="t('common.confirm')"></span>
                    <span x-show="clearingHistory" x-text="t('common.processing')"></span>
                </button>
            </div>
        </div>
    </div>
</div>
