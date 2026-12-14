import { resolveAiAgentRoute } from './routes';

/**
 * AI Agent Widget 模块：settings
 * 说明：由原 ai-agent-widget.js 拆分，保持行为不变。
 */

function createAiAgentSettingsModule(config) {
    return {
// ===== 设置管理 =====
        loadSettings() {
            try {
                const saved = localStorage.getItem('ai_agent_settings');
                if (saved) {
                    const parsed = JSON.parse(saved);
                    this.settings = {
                        ...this.settings,
                        responseLength: parsed.responseLength || this.settings.responseLength,
                    };
                }
            } catch (e) {
                console.warn('Failed to load AI Agent settings:', e);
            }
        },

        async saveSettings() {
            const payload = {
                responseLength: this.settings.responseLength,
            };

            // 先保存到本地存储
            try {
                if (typeof localStorage !== 'undefined') {
                    localStorage.setItem('ai_agent_settings', JSON.stringify(payload));
                }
            } catch (e) {
                console.warn('Failed to save AI Agent settings to localStorage:', e);
            }

            // 然后同步到后端
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                const response = await fetch(resolveAiAgentRoute(config.routes, 'saveSettings'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || ''
                    },
                    body: JSON.stringify(payload)
                });

                const data = await response.json();
                if (data.success) {
                    this.showSaveStatus(this.t('settings.saved'));
                } else {
                    this.showSaveStatus(this.t('settings.save_failed'));
                }
            } catch (e) {
                console.error(this.t('errors.save_settings_failed') + ':', e);
                this.showSaveStatus(this.t('settings.save_failed'));
            }
        },

        showSaveStatus(message) {
            this.settingsSaveStatus = message;
            setTimeout(() => {
                this.settingsSaveStatus = '';
            }, 2000);
        },
    };
}

export { createAiAgentSettingsModule };
