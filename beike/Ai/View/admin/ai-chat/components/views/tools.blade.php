{{--
    AI Agent Tools List View
    工具列表视图

    依赖：
    - x-data: aiAgentDrawer()
    - 状态: toolsData, viewStates
    - 方法: loadToolsData()

    按需加载：
    - 首次访问时显示骨架屏
    - 数据加载完成后显示真实内容
--}}

<div x-show="currentView === 'tools'" x-cloak class="view-tools">
    {{-- 加载中 - 骨架屏 --}}
    <div x-show="!viewStates.tools.dataLoaded" class="tools-skeleton">
        <div class="tools-skeleton-item"></div>
        <div class="tools-skeleton-item"></div>
        <div class="tools-skeleton-item"></div>
    </div>

    {{-- 加载完成 - 工具列表 --}}
    <div x-show="viewStates.tools.dataLoaded" class="tools-content">
        {{-- 空状态 --}}
        <div x-show="Object.keys(toolsData).length === 0" class="tools-empty">
            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
            </svg>
            <p x-text="t('tools.empty')"></p>
        </div>

        {{-- 分类折叠列表（手风琴模式：同时只展开一个，默认展开第一个） --}}
        <div x-show="Object.keys(toolsData).length > 0" class="tools-list">
            <template x-for="(tools, category) in toolsData" :key="category">
                <div class="tools-category">
                    <button @click="activeToolCategory = (activeToolCategory === category) ? null : category" class="tools-category-header">
                        <span class="tools-chevron" :class="{ 'is-open': activeToolCategory === category }">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <polyline points="6 9 12 15 18 9"/>
                            </svg>
                        </span>
                        <span x-text="category"></span>
                        <span class="tools-count" x-text="'(' + tools.length + ')'"></span>
                    </button>
                    <div x-show="activeToolCategory === category" class="tools-category-items">
                        <template x-for="tool in tools" :key="tool.name">
                            <div class="tool-item">
                                <span class="tool-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                                    </svg>
                                </span>
                                <div class="tool-info">
                                    <span class="tool-name" x-text="tool.name"></span>
                                    <span class="tool-desc" x-text="tool.description || t('common.no_desc')"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
