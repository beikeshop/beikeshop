/**
 * AI Agent Widget 路由解析
 * 优先使用 Blade 注入的 config.routes，fallback 对齐 beike/Ai/Routes/admin.php
 */

const AI_AGENT_ROUTE_FALLBACKS = {
    send: '/admin/ai/chat/send',
    stream: '/admin/ai/chat/stream',
    notifications: '/admin/ai-agent/notifications',
    sceneConfig: '/admin/ai/scene-config',
    history: '/admin/ai/history',
    historyClear: '/admin/ai/history/clear',
    conversationMessages: '/admin/ai/conversation',
    settings: '/admin/ai-agent/settings',
    saveSettings: '/admin/ai-agent/settings/save',
    providers: '/admin/ai-agent/providers',
    tools: '/admin/ai/tools',
};

function resolveAiAgentRoute(routes, key) {
    const configured = routes?.[key];
    if (typeof configured === 'string' && configured.trim() !== '') {
        return configured;
    }

    return AI_AGENT_ROUTE_FALLBACKS[key] || '';
}

function buildConversationMessagesUrl(routes, conversationId, scene) {
    const base = resolveAiAgentRoute(routes, 'conversationMessages');
    const url = `${base}/${encodeURIComponent(String(conversationId))}/messages`;

    if (scene === undefined || scene === null || String(scene).trim() === '') {
        return url;
    }

    return `${url}?scene=${encodeURIComponent(String(scene))}`;
}

export { AI_AGENT_ROUTE_FALLBACKS, resolveAiAgentRoute, buildConversationMessagesUrl };
