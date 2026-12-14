{{--
    Agent Selector Component
    Agent 选择器组件

    依赖：
    - x-data: aiAgentDrawer()
    - 状态: currentAgent
    - 方法: selectAgent()
--}}

<div class="agent-selector" x-data="agentSelectorComponent()" x-init="init()">
    <div class="agent-list">
        <template x-for="agent in agents" :key="agent.handle">
            <button
                class="agent-item"
                :class="{ 'active': currentAgent === agent.handle }"
                @click="selectAgent(agent)"
                :title="agent.description"
            >
                <span class="agent-icon" x-html="agent.icon"></span>
                <span class="agent-name" x-text="agent.name"></span>
            </button>
        </template>
    </div>
</div>

<script>
function agentSelectorComponent() {
    return {
        agents: [],
        currentAgent: 'admin',
        loading: false,

        async init() {
            await this.loadAgents();
        },

        async loadAgents() {
            if (this.loading) return; // 防止重复请求
            this.loading = true;

            try {
                const response = await fetch('{{ admin_route("ai.scenes") }}');
                const data = await response.json();
                if (data.success && data.data) {
                    this.agents = data.data.map(scene => ({
                        handle: scene.handle || scene.key,
                        name: scene.name || this.formatHandle(scene.handle || scene.key),
                        description: scene.description || '',
                        icon: this.getAgentIcon(scene.handle || scene.key)
                    }));
                    // 设置默认 agent
                    if (this.agents.length > 0 && !this.currentAgent) {
                        this.currentAgent = this.agents[0].handle;
                    }
                } else {
                    // Fallback agents if API fails or returns no data
                    this.agents = this.getDefaultAgents();
                }
            } catch (error) {
                console.warn('Failed to load agents from API, using defaults:', error);
                this.agents = this.getDefaultAgents();
            } finally {
                this.loading = false;
            }
        },

        getDefaultAgents() {
            const handles = ['admin', 'order-analysis', 'customer-insight', 'product-catalog'];
            return handles.map(handle => ({
                handle,
                name: this.formatHandle(handle),
                description: '',
                icon: this.getAgentIcon(handle)
            }));
        },

        formatHandle(handle) {
            const names = @json(trans('admin.ai.ui.agents'));
            return names[handle] || handle.replace(/-/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
        },

        getAgentIcon(handle) {
            const icons = {
                'admin': '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M8 1a2 2 0 0 1 2 2v4H6V3a2 2 0 0 1 2-2zm3 6V3a3 3 0 0 0-6 0v4a2 2 0 0 0-2 2v5a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"/></svg>',
                'order-analysis': '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5zM3.102 4l1.313 7h8.17l1.313-7H3.102zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>',
                'customer-insight': '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M7 14s-1 0-1-1 1-4 5-4 5 3 5 4-1 1-1 1H7Zm4-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-5.784 6A2.238 2.238 0 0 1 5 13c0-1.355.68-2.75 1.936-3.72A6.325 6.325 0 0 0 5 9c-4 0-5 3-5 4s1 1 1 1h4.216ZM4.5 8a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/></svg>',
                'product-catalog': '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M8.186 1.113a.5.5 0 0 0-.372 0L1.846 3.5 8 5.869 14.154 3.5 8.186 1.113zM15 4.239l-6.5 2.6v7.922l6.5-2.6V4.24zM7.5 14.762V6.838L1 4.239v7.923l6.5 2.6z"/></svg>'
            };
            return icons[handle] || icons['admin'];
        },

        selectAgent(agent) {
            this.currentAgent = agent.handle;
            window.dispatchEvent(new CustomEvent('agent-changed', { detail: agent }));
        }
    };
}
</script>
