{{--
    AI Agent Settings View Component
    设置视图 - 用户级偏好选择
--}}

<div x-show="currentView === 'settings'" x-cloak class="view-settings">
    <div x-show="!viewStates.settings.dataLoaded" class="settings-skeleton">
        <div class="skeleton-section"></div>
        <div class="skeleton-card"></div>
    </div>

    <div x-show="viewStates.settings.dataLoaded" class="settings-content">
        <div class="settings-section">
            <h3 class="section-label">{{ __('admin.ai.ui.settings.response_style') }}</h3>
            <p class="settings-desc">{{ __('admin.ai.ui.settings.response_style_desc') }}</p>
            <div class="reply-style-cards">
                <label class="reply-style-card" :class="{ 'reply-style-card-active': settings.responseLength === 'concise' }">
                    <input type="radio" x-model="settings.responseLength" value="concise" @change="saveSettings" class="sr-only">
                    <div class="reply-style-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="4" y1="9" x2="20" y2="9"/>
                            <line x1="4" y1="15" x2="14" y2="15"/>
                        </svg>
                    </div>
                    <div class="reply-style-body">
                        <strong>{{ __('admin.ai.ui.settings.concise') }}</strong>
                        <span>{{ __('admin.ai.ui.settings.concise_desc') }}</span>
                    </div>
                </label>

                <label class="reply-style-card" :class="{ 'reply-style-card-active': settings.responseLength === 'balanced' }">
                    <input type="radio" x-model="settings.responseLength" value="balanced" @change="saveSettings" class="sr-only">
                    <div class="reply-style-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="4" y1="7" x2="20" y2="7"/>
                            <line x1="4" y1="12" x2="20" y2="12"/>
                            <line x1="4" y1="17" x2="14" y2="17"/>
                        </svg>
                    </div>
                    <div class="reply-style-body">
                        <strong>{{ __('admin.ai.ui.settings.balanced') }}</strong>
                        <span>{{ __('admin.ai.ui.settings.balanced_desc') }}</span>
                    </div>
                </label>

                <label class="reply-style-card" :class="{ 'reply-style-card-active': settings.responseLength === 'detailed' }">
                    <input type="radio" x-model="settings.responseLength" value="detailed" @change="saveSettings" class="sr-only">
                    <div class="reply-style-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="4" y1="5" x2="20" y2="5"/>
                            <line x1="4" y1="10" x2="20" y2="10"/>
                            <line x1="4" y1="15" x2="20" y2="15"/>
                            <line x1="4" y1="20" x2="12" y2="20"/>
                        </svg>
                    </div>
                    <div class="reply-style-body">
                        <strong>{{ __('admin.ai.ui.settings.detailed') }}</strong>
                        <span>{{ __('admin.ai.ui.settings.detailed_desc') }}</span>
                    </div>
                </label>
            </div>
        </div>

        <div class="settings-save-status" x-show="settingsSaveStatus" x-transition.opacity>
            <span x-text="settingsSaveStatus"></span>
        </div>
    </div>
</div>
