{{--
    AI Agent Backdrop Component
    遮罩层，点击关闭抽屉

    依赖：
    - x-data: aiAgentDrawer()
    - 状态: isOpen
    - 方法: closeDrawer()
--}}

<div
    x-show="isOpen"
    x-cloak
    @click="closeDrawer()"
    x-transition:enter="transition-opacity ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition-opacity ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="ai-agent-backdrop"
></div>
