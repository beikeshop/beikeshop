{{--
    AI Agent Float Button Component
    浮动按钮，用于打开/关闭 AI Agent 抽屉
--}}

@php
    $agentName = system_setting('base.ai_agent_name', 'Beike AI');
@endphp

<button
    id="ai-agent-float-btn"
    class="ai-agent-float-btn"
    aria-label="{{ __('admin.ai.ui.aria.open_assistant', ['name' => $agentName]) }}"
    title="{{ $agentName }} - {{ __('admin.ai.ui.aria.assistant_suffix') }}"
    type="button"
>
    <span class="ai-agent-pulse"></span>
    <span class="ai-agent-pulse ai-agent-pulse-delay-1"></span>
    <span class="ai-agent-pulse ai-agent-pulse-delay-2"></span>

    <span class="ai-agent-float-icon" id="ai-float-icon-container">
        <img src="{{ asset('image/beikeshop_ai_logo.png') }}" alt="AI Agent Icon" style="width:36px;height:36px;object-fit:contain;border-radius:4px;" class="ai-agent-icon">
    </span>

    <span id="ai-agent-badge" class="ai-agent-badge" style="display: none;" aria-label="{{ __('admin.ai.ui.aria.new_messages') }}"></span>
</button>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var btn = document.getElementById('ai-agent-float-btn');
        if (btn) {
            btn.addEventListener('click', function() {
                if (typeof Alpine !== 'undefined' && Alpine.store && Alpine.store('aiAgent')) {
                    Alpine.store('aiAgent').openDrawer();
                } else {
                    var drawer = document.querySelector('.ai-agent-drawer');
                    if (drawer) {
                        drawer.style.display = 'flex';
                        btn.classList.add('active');
                    }
                }
            });
        }
    });
</script>
