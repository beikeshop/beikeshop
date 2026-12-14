{{--
    AI Agent Chat View Component
    聊天视图
--}}

<div x-show="isChatView(currentView)" x-cloak class="view-chat">
    <div class="chat-container" x-ref="chatContainer" @click.capture="handleChatDynamicClick($event)">
        <div x-show="messages.length === 0" class="chat-welcome">
            <div class="chat-welcome-icon" x-html="iconHtmlLarge"></div>
            <h3 x-text="sceneConfig[getSceneKey(currentView)]?.title || t('scenes.default_ready_title')"></h3>
            <p x-text="sceneConfig[getSceneKey(currentView)]?.welcomeMessage || t('scenes.default_ready_hint')"></p>
        </div>

        <template x-for="(msg, index) in messages" :key="msg.id || index">
            <div class="chat-message" :class="msg.role">
                <div class="message-avatar">
                    <template x-if="msg.role === 'assistant'">
                        <div class="avatar-ai" x-html="iconHtmlSmall"></div>
                    </template>
                    <template x-if="msg.role === 'user'">
                        <div class="avatar-user">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                                <path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0zm4 8c0 1-1 1-1 1H3s-1 0-1-1 1-4 6-4 6 3 6 4zm-1-.004c-.001-.246-.154-.986-.832-1.664C11.516 10.68 10.289 10 8 10c-2.29 0-3.516.68-4.168 1.332-.678.678-.83 1.418-.832 1.664h10z"/>
                            </svg>
                        </div>
                    </template>
                </div>

                <div class="message-content">
                    <div class="message-bubble" :class="{ 'message-bubble-streaming': msg.streaming }">
                        <div x-show="msg.streaming && !msg.content" class="typing-indicator typing-indicator-inline">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                        <div class="message-content-text" x-show="!msg.streaming || msg.content" x-html="renderContent(msg.content, getMessageTemplate(msg), msg)"></div>
                        <div x-show="shouldShowInlineQuickPrompts(msg, index)" class="message-quick-prompts">
                            <div class="message-quick-prompts-label" x-text="t('chat.quick_prompts_label')"></div>
                            <div class="message-quick-prompts-list">
                                <template x-for="prompt in currentQuickPrompts()" :key="prompt.key">
                                    <button type="button" class="message-quick-prompt-chip" @click="quickAsk(prompt.text)" x-text="prompt.text"></button>
                                </template>
                            </div>
                        </div>
                        <span x-show="msg.streaming && msg.content" class="streaming-cursor" aria-hidden="true"></span>
                    </div>
                    <div class="message-meta">
                        <span x-text="msg.time"></span>
                        <button @click="copyMessage(msg.content)" class="copy-btn" x-show="msg.role === 'assistant'">
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor" viewBox="0 0 16 16">
                                <path d="M4 1.5H3a2 2 0 0 0-2 2V14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V3.5a2 2 0 0 0-2-2h-1v1h1a1 1 0 0 1 1 1V14a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V3.5a1 1 0 0 1 1-1h1v-1z"/>
                                <path d="M9.5 1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1-.5-.5v-1a.5.5 0 0 1 .5-.5h3zm-3-1A1.5 1.5 0 0 0 5 1.5v1A1.5 1.5 0 0 0 6.5 4h3A1.5 1.5 0 0 0 11 2.5v-1A1.5 1.5 0 0 0 9.5 0h-3z"/>
                            </svg>
                            <span x-text="t('common.copy')"></span>
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <div x-show="isCurrentSceneLoading() && !hasActiveStreamingMessage()" class="chat-message assistant">
            <div class="message-avatar">
                <div class="avatar-ai" x-html="iconHtmlSmall"></div>
            </div>
            <div class="message-content">
                <div class="typing-indicator">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        </div>
    </div>

    <div class="chat-input-area">
        <form @submit.prevent="sendMessage()" class="chat-form">
            <div class="chat-input-wrapper">
                <textarea
                    x-model="userInput"
                    @keydown.enter.prevent="handleEnter($event)"
                    placeholder="{{ __('admin.ai.ui.chat.input_placeholder') }}"
                    rows="1"
                    class="chat-input"
                    x-ref="chatInput"
                    maxlength="{{ system_setting('base.ai_message_max_length', 500) }}"
                    :maxlength="messageMaxLength"
                    :disabled="isCurrentSceneLoading()"
                ></textarea>
                <button type="submit" class="chat-send-btn" :disabled="isCurrentSceneLoading() || !userInput.trim()">
                    <svg x-show="!isCurrentSceneLoading()" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M15.854.146a.5.5 0 0 1 .11.54l-5.819 14.547a.75.75 0 0 1-1.329.124l-3.178-4.995L.643 7.184a.75.75 0 0 1 .124-1.33L15.314.037a.5.5 0 0 1 .54.11ZM6.636 10.07l2.761 4.338L14.13 2.576 6.636 10.07Zm6.787-8.201L1.591 6.602l4.339 2.76 7.494-7.493Z"/>
                    </svg>
                    <svg x-show="isCurrentSceneLoading()" class="spin" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M8 1a7 7 0 1 0 0 14A7 7 0 0 0 8 1zm0 1a6 6 0 1 1 0 12A6 6 0 0 1 8 2z"/>
                    </svg>
                </button>
            </div>
            <div class="chat-input-hint">
                <span x-text="hasPendingConfirmation() ? t('chat.pending_confirmation_hint') : ''"></span>
                <span
                    class="chat-input-count"
                    :class="{ 'chat-input-count-hidden': userInput.length === 0 }"
                    x-text="userInput.length + '/' + messageMaxLength"
                ></span>
            </div>
        </form>
    </div>
</div>
