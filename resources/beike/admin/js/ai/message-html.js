/**
 * 判断 AI 消息 HTML 是否已是可独立展示的组件片段（无需再包 message-card / message-bubble 样式）。
 */
const AI_SELF_CONTAINED_HTML_MARKERS = [
    'ai-product-card',
    'ai-product-field',
    'ai-product-list',
    'ai-article-card',
    'ai-article-list',
    'ai-article-empty',
    'ai-block',
    'ai-tool-result-notice',
    'ai-form-helper-result',
    'ai-optimization-result',
    'ai-human-loop-result',
    'ai-selection-helper',
    'message-table',
    'message-confirmation',
    'confirmation-card',
    'confirmation-bubble',
    'ai-card',
    'ai-cards',
    'ai-empty',
];

function isSelfContainedAiMessageHtml(html) {
    if (typeof html !== 'string') {
        return false;
    }

    const trimmed = html.trim();
    if (trimmed === '' || trimmed.includes('&lt;')) {
        return false;
    }

    if (AI_SELF_CONTAINED_HTML_MARKERS.some((marker) => trimmed.includes(marker))) {
        return true;
    }

    return /<div[^>]*class="[^"]*\bai-[a-z0-9-]+/i.test(trimmed);
}

export { isSelfContainedAiMessageHtml };
