import { getAiAgentConfig } from './widget-helpers';
import { AiFieldLabels } from './field-labels';
import { AiChatI18n } from './i18n';
import { createAiAgentState } from './modules/state';
import { createAiAgentLifecycleModule } from './modules/lifecycle';
import { createAiAgentNavigationModule } from './modules/navigation';
import { createAiAgentViewModule } from './modules/view';
import { createAiAgentChatModule } from './modules/chat';
import { createAiAgentMessageModule } from './modules/message';
import { createAiAgentPersistenceModule } from './modules/persistence';
import { createAiAgentSettingsModule } from './modules/settings';
import { createAiAgentHelperModule } from './modules/helper';

// 将函数暴露到全局作用域，供 Alpine.js 使用
/**
 * 按功能拆分：生命周期、导航、视图、聊天、消息渲染、持久化、设置、辅助工具。
 * 说明：
 * - 仅重构结构，不改变现有对外接口（window.aiAgentDrawer）
 * - 各模块通过 this 访问共享状态，保持原有 Alpine.js 行为
 */

/**
 * AI Agent Widget 入口文件
 * 说明：
 * - 公共配置及辅助函数位于 widget-helpers.js
 * - 具体功能实现拆分在 ai/modules/ 目录
 */

window.aiAgentDrawer = function() {
    const config = getAiAgentConfig();

    if (typeof AiFieldLabels !== 'undefined' && config.fieldLabels) {
        AiFieldLabels.configure(config.fieldLabels);
    }

    if (typeof AiChatI18n !== 'undefined' && config.i18n) {
        AiChatI18n.configure(config.i18n);
    }

    // 先建立共享状态，再挂载功能模块方法
    const drawer = createAiAgentState(config);

    Object.assign(
        drawer,
        createAiAgentLifecycleModule(config),
        createAiAgentNavigationModule(),
        createAiAgentViewModule(config),
        createAiAgentChatModule(config),
        createAiAgentMessageModule(),
        createAiAgentPersistenceModule(),
        createAiAgentSettingsModule(config),
        createAiAgentHelperModule(config)
    );

    return drawer;
}
