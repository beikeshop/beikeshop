import { AiChatI18n } from './i18n';
import { AI_AGENT_ROUTE_FALLBACKS } from './modules/routes';
import { MessageRenderer } from './MessageRenderer';
import { ComponentRegistry } from './ComponentRegistry';

/**
 * AI Agent Drawer Widget JavaScript
 * BeikeShop AI Assistant - Alpine.js 组件
 *
 * 功能：
 * - 抽屉式 AI 助手界面
 * - 多视图切换（Dashboard、Chat、History、Settings）
 * - 按需加载视图数据
 * - 聊天消息发送和接收
 */

// ===== 常量配置 =====
const AI_AGENT_CONFIG = {
    ANIMATION: {
        FADE_DURATION: 150,
        SLIDE_DURATION: 200,
    },
    CHECK_INTERVAL: 30000, // 30 seconds
    STORAGE: {
        DRAWER_STATE_KEY: 'ai_agent_drawer_state',
        LAST_MESSAGE_KEY: 'ai_agent_last_message',
        SETTINGS_KEY: 'ai_agent_settings',
        CONVERSATION_IDS_KEY: 'ai_agent_conversation_ids',
        CLIENT_SESSION_IDS_KEY: 'ai_agent_client_session_ids',
        SIDEBAR_COLLAPSED_KEY: 'ai_agent_sidebar_collapsed',
        CURRENT_VIEW_KEY: 'ai_agent_current_view',
    },
    DEBOUNCE: {
        INPUT_DELAY: 100,
        RESIZE_DELAY: 150,
    }
};

function buildPersistableViewSet(navigation = []) {
    const persistable = new Set(['chat', 'dashboard']);

    navigation.forEach((item) => {
        if (!item?.target || item.action === 'newChat') {
            return;
        }

        persistable.add(item.target);
    });

    return persistable;
}

function resolveInitialCurrentView(config) {
    const fallback = config.defaults?.defaultScene || 'dashboard';
    const navigation = Array.isArray(config.defaults?.navigation) ? config.defaults.navigation : [];
    const persistable = buildPersistableViewSet(navigation);

    try {
        if (typeof localStorage !== 'undefined') {
            const saved = localStorage.getItem(AI_AGENT_CONFIG.STORAGE.CURRENT_VIEW_KEY);
            if (saved && persistable.has(saved)) {
                return saved;
            }
        }
    } catch (e) {
        // ignore storage read errors
    }

    return fallback;
}

function resolveInitialPageTitle(config, view) {
    const navigation = Array.isArray(config.defaults?.navigation) ? config.defaults.navigation : [];
    const menu = navigation.find((item) => item.target === view || item.key === view);

    return menu?.title || (typeof AiChatI18n !== 'undefined' ? AiChatI18n.t('common.home') : 'Home');
}

// ===== 路由配置（从 Blade 模板注入的 JSON 读取） =====
function getAiAgentConfig() {
    const el = document.getElementById('ai-agent-config');
    if (el && el.textContent) {
        try {
            return JSON.parse(el.textContent);
        } catch (e) {
            console.warn('Failed to parse AI Agent config:', e);
        }
    }
    return {
        routes: {
            send: AI_AGENT_ROUTE_FALLBACKS.send,
            stream: AI_AGENT_ROUTE_FALLBACKS.stream,
            notifications: AI_AGENT_ROUTE_FALLBACKS.notifications,
            sceneConfig: AI_AGENT_ROUTE_FALLBACKS.sceneConfig,
            bootstrap: AI_AGENT_ROUTE_FALLBACKS.sceneConfig,
            history: AI_AGENT_ROUTE_FALLBACKS.history,
            historyClear: AI_AGENT_ROUTE_FALLBACKS.historyClear,
            conversationMessages: AI_AGENT_ROUTE_FALLBACKS.conversationMessages,
            settings: AI_AGENT_ROUTE_FALLBACKS.settings,
            saveSettings: AI_AGENT_ROUTE_FALLBACKS.saveSettings,
            providers: AI_AGENT_ROUTE_FALLBACKS.providers,
            tools: AI_AGENT_ROUTE_FALLBACKS.tools,
        },
        defaults: {}
    };
}


function createMessageRenderer() {
    if (typeof MessageRenderer === 'undefined' || typeof ComponentRegistry === 'undefined') {
        return null;
    }

    return new MessageRenderer(new ComponentRegistry());
}

function ensureAiImageLightbox() {
    if (typeof document === 'undefined') {
        return null;
    }

    let lightbox = document.getElementById('ai-image-lightbox');
    if (lightbox) {
        return lightbox;
    }

    lightbox = document.createElement('div');
    lightbox.id = 'ai-image-lightbox';
    lightbox.className = 'ai-image-lightbox';
    lightbox.innerHTML = `
        <button type="button" class="ai-image-lightbox__close" aria-label="${typeof AiChatI18n !== 'undefined' ? AiChatI18n.t('aria.close_preview') : 'Close preview'}">&times;</button>
        <div class="ai-image-lightbox__stage">
            <img class="ai-image-lightbox__img" alt="">
        </div>
    `;

    lightbox.addEventListener('click', (event) => {
        if (event.target === lightbox || event.target.closest('.ai-image-lightbox__close')) {
            closeAiImageLightbox();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAiImageLightbox();
        }
    });

    document.body.appendChild(lightbox);
    return lightbox;
}

function openAiImageLightbox(src, alt = '') {
    const previewSrc = String(src || '').trim();
    if (!previewSrc) {
        return;
    }

    const lightbox = ensureAiImageLightbox();
    if (!lightbox) {
        return;
    }

    const image = lightbox.querySelector('.ai-image-lightbox__img');
    if (!image) {
        return;
    }

    image.src = previewSrc;
    image.alt = alt || '';
    lightbox.classList.add('is-open');
    document.body.classList.add('ai-image-lightbox-open');
}

function closeAiImageLightbox() {
    const lightbox = document.getElementById('ai-image-lightbox');
    if (!lightbox) {
        return;
    }

    lightbox.classList.remove('is-open');
    document.body.classList.remove('ai-image-lightbox-open');

    const image = lightbox.querySelector('.ai-image-lightbox__img');
    if (image) {
        image.removeAttribute('src');
    }
}

export { getAiAgentConfig, createMessageRenderer, openAiImageLightbox, AI_AGENT_CONFIG, buildPersistableViewSet, resolveInitialCurrentView, resolveInitialPageTitle };
