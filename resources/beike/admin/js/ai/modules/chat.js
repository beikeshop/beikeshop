import { resolveAiAgentRoute } from './routes';
import { isSelfContainedAiMessageHtml } from '../message-html';
import { TableComponent } from '../components/table-component';
import { AiFieldLabels } from '../field-labels';

/**
 * AI Agent Widget 模块：chat
 * 说明：由原 ai-agent-widget.js 拆分，保持行为不变。
 */

function createAiAgentChatModule(config) {
    return {
// ===== 聊天功能 =====
        handleEnter(e) {
            if (!e || !(e instanceof Event)) return;
            if (!this.$refs.chatInput) return;

            if (e.shiftKey) {
                // Shift+Enter 换行
                const textarea = this.$refs.chatInput;
                if (!textarea) return;

                const start = textarea.selectionStart || 0;
                const end = textarea.selectionEnd || 0;
                const value = this.userInput || '';
                this.userInput = value.substring(0, start) + '\n' + value.substring(end);
                this.$nextTick(() => {
                    const ta = this.$refs.chatInput;
                    if (ta) {
                        ta.selectionStart = ta.selectionEnd = start + 1;
                    }
                });
            } else {
                // Enter 发送
                this.sendMessage();
            }
        },

        // ===== 获取当前场景的场景key（用于后端API） =====
        getCurrentSceneForApi() {
            return this.getSceneHandle(this.getSceneKey(this.currentView));
        },

        buildCurrentRequestContext() {
            const sceneKey = this.getConversationStorageKey(this.currentView);

            const context = {
                scene: this.getCurrentSceneForApi(),
                sceneKey,
                conversationId: this.conversationIds?.[sceneKey] || null,
                clientSessionId: this.ensureClientSessionId(sceneKey),
                forceNew: this.consumeForceNewConversation(sceneKey),
            };

            const pendingMessage = this.getLatestPendingConfirmationMessage();
            if (pendingMessage?.confirmationPayload) {
                context.confirmationPayload = pendingMessage.confirmationPayload;
            }

            return context;
        },

        buildConfirmationContext({ scene, sceneKey, conversationId = null, clientSessionId = null }) {
            const normalizedSceneKey = sceneKey || this.getConversationStorageKey(this.currentView);

            return {
                scene: scene || this.getCurrentSceneForApi(),
                sceneKey: normalizedSceneKey,
                conversationId,
                clientSessionId: clientSessionId || this.ensureClientSessionId(normalizedSceneKey)
            };
        },

        buildConfirmationPayload(data = {}) {
            return {
                confirmationId: data.confirmationId || null,
                toolName: data.toolName || null,
                arguments: data.arguments && typeof data.arguments === 'object' ? data.arguments : null,
                ui: data.ui && typeof data.ui === 'object' ? data.ui : null,
            };
        },

        async sendMessage(textOverride = null, contextOverride = null) {
            const isConfirmationAction = !!(contextOverride && contextOverride.confirmationPayload);
            const text = typeof textOverride === 'string'
                ? textOverride.trim()
                : (this.userInput ? this.userInput.trim() : '');
            const requestContext = contextOverride || this.buildCurrentRequestContext();
            const { scene, sceneKey } = requestContext;

            if ((!text && !isConfirmationAction) || (this.isSceneLoading(sceneKey) && !isConfirmationAction)) return;
            const sceneMessages = this.conversations[sceneKey] || (this.conversations[sceneKey] = []);

            if (!isConfirmationAction) {
                const userMsg = {
                    id: ++this.messageId,
                    role: 'user',
                    content: text,
                    time: this.formatTime()
                };

                sceneMessages.push(userMsg);
                this.messages = sceneMessages;
                this.userInput = '';
                this.scrollToBottom();
                this.saveCurrentConversation();
            } else {
                this.userInput = '';
            }
            this.setSceneLoading(sceneKey, true);

            const assistantMsg = {
                id: ++this.messageId,
                role: 'assistant',
                content: '',
                time: this.formatTime(),
                streaming: true
            };

            sceneMessages.push(assistantMsg);
            this.messages = sceneMessages;
            this.scrollToBottom();
            this.saveCurrentConversation();

            try {
                await this.streamAssistantResponse({
                    message: text,
                    scene,
                    sceneKey,
                    conversationId: requestContext.conversationId,
                    clientSessionId: requestContext.clientSessionId,
                    forceNew: requestContext.forceNew || false,
                    confirmationPayload: requestContext.confirmationPayload || null,
                    confirmationAction: requestContext.confirmationAction || 'confirm',
                    assistantMsg
                });
            } catch (error) {
                this.releasePendingConfirmationMessages();
                this.removeMessageFromConversation(sceneKey, assistantMsg);
                const errorMsg = error?.name === 'AbortError'
                    ? this.t('errors.request_timeout')
                    : (error?.message ? this.t('errors.request_failed', { message: error.message }) : this.t('errors.network_failed'));
                sceneMessages.push({
                    id: ++this.messageId,
                    role: 'assistant',
                    content: errorMsg,
                    time: this.formatTime()
                });
            } finally {
                this.releasePendingConfirmationMessages();
                this.finishStreamingAssistantMessage(sceneKey, assistantMsg.id);
                this.setSceneLoading(sceneKey, false);
                this.scrollToBottom();
                this.saveCurrentConversation();
                await this.refreshHistoryIfLoaded();
            }
        },

        async streamAssistantResponse({ message, scene, sceneKey, conversationId, clientSessionId, forceNew = false, confirmationPayload = null, confirmationAction = 'confirm', assistantMsg }) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            const isConfirmation = !!(confirmationPayload && confirmationPayload.confirmationId);
            const controller = new AbortController();
            const timeoutMs = isConfirmation ? 30000 : 120000;
            const timeoutId = setTimeout(() => controller.abort(), timeoutMs);
            const response = await fetch(resolveAiAgentRoute(config.routes, 'stream'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'text/event-stream',
                    'X-CSRF-TOKEN': csrfToken || ''
                },
                body: JSON.stringify({
                    message,
                    scene,
                    conversation_id: conversationId,
                    force_new: forceNew,
                    client_session_id: clientSessionId,
                    confirmation_payload: confirmationPayload ? {
                        confirmation_id: confirmationPayload.confirmationId,
                        tool_name: confirmationPayload.toolName,
                        arguments: {
                            ...(confirmationPayload.arguments || {}),
                            __confirmation_action: confirmationAction
                        }
                    } : null
                }),
                signal: controller.signal
            }).finally(() => clearTimeout(timeoutId));

            if (!response.ok) {
                const errorData = await response.json().catch(() => ({}));
                throw new Error(errorData.message || `HTTP ${response.status}`);
            }

            const contentType = response.headers.get('Content-Type') || '';
            if (!contentType.includes('text/event-stream')) {
                const payload = await response.json().catch(() => ({}));

                this.rememberConversationId(sceneKey, payload.conversation_id);

                // 优先使用 message_content 渲染（确认后执行结果等结构化数据）
                const mc = payload.message_content && typeof payload.message_content === 'object'
                    ? payload.message_content : null;
                if (mc && mc.content !== undefined && mc.content !== null) {
                    const mcType = mc.type || 'text';
                    const mcMeta = mc.meta || payload.meta || null;
                    try {
                        const html = await this.renderMessageWithRenderer(mcType, mc.content, mcMeta);
                        this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                            content: typeof html === 'string' && html.trim() !== '' ? html : (payload.content ?? payload.message ?? ''),
                            type: typeof html === 'string' && html.trim() !== '' ? 'richtext' : mcType,
                            meta: mcMeta,
                        });
                    } catch {
                        this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                            content: payload.content ?? payload.message ?? this.t('errors.generic_failed'),
                            type: payload.type || 'text',
                            meta: payload.meta || null,
                        });
                    }
                } else {
                    this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                        content: payload.content ?? payload.message ?? this.t('errors.generic_failed'),
                        type: payload.type || 'text',
                        meta: payload.meta || null,
                    });
                }

                const reactiveAssistantMsg = this.getConversationMessage(sceneKey, assistantMsg.id);
                if (reactiveAssistantMsg) {
                    this.applyConfirmationStateToAssistantMessage(reactiveAssistantMsg, payload);
                }

                if (payload.confirmation_resolved || this.isConfirmationResolvedMessage(payload.message)) {
                    this.resolvePendingConfirmationMessages();
                } else if (this.messageIncludesAny(payload.message, ['errors.confirmation_pending_snippet'])) {
                    this.releasePendingConfirmationMessages();
                }

                return;
            }

            if (!response.body) {
                throw new Error(this.t('errors.stream_unavailable'));
            }

            const reader = response.body.getReader();
            const decoder = new TextDecoder();
            let accumulatedText = '';
            let buffer = '';
            let confirmationOverrideActive = false;
            let lastMessageType = 'text';
            let hasRenderedToolResult = false;

            while (true) {
                const { done, value } = await reader.read();
                if (done) {
                    break;
                }

                buffer += decoder.decode(value, { stream: true });
                const lines = buffer.split('\n');
                buffer = lines.pop() || '';

                for (const line of lines) {
                    if (!line.startsWith('data: ')) {
                        continue;
                    }

                    const data = line.slice(6);
                    if (data === '[DONE]') {
                        this.updateStreamingAssistantMessage(
                            sceneKey,
                            assistantMsg.id,
                            {
                                content: accumulatedText.trim() || this.getConversationMessage(sceneKey, assistantMsg.id)?.content || '',
                                type: lastMessageType,
                            }
                        );

                        return;
                    }

                    try {
                        const parsed = JSON.parse(data);

                        if (!parsed.type && this.isToolResultEnvelope(parsed)) {
                            const toolResult = this.parseStreamToolResult(parsed);
                            const toolResultText = this.extractToolResultText(toolResult);
                            if (toolResultText) {
                                accumulatedText = toolResultText;
                                lastMessageType = this.isTrustedRenderedHtml(toolResultText) ? 'richtext' : 'text';
                                hasRenderedToolResult = true;
                                this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                                    content: accumulatedText,
                                    type: lastMessageType,
                                });
                                this.scrollToBottom();
                            }
                            continue;
                        }

                        if (parsed.type === 'text_delta') {
                            if (confirmationOverrideActive) {
                                continue;
                            }

                            // 当 tool_result 已输出 HTML 卡片或图片时，不再追加 LLM 的文本增量
                            // 因为卡片/图片已是最佳展示，LLM 的文本描述是冗余的
                            if (lastMessageType === 'richtext' || lastMessageType === 'image' || hasRenderedToolResult) {
                                continue;
                            }

                            accumulatedText += parsed.delta || '';
                            this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, accumulatedText);
                            this.scrollToBottom();
                            continue;
                        }

                        if (parsed.type === 'tool_result') {
                            // 优先读取完整 result 包，避免丢失 data/meta/success 等确认流程字段
                            const toolResult = this.parseStreamToolResult(parsed.result ?? parsed.content ?? parsed.output);
                            const messageContent = this.resolveStructuredMessageContent(parsed);
                            const blocks = this.resolveBlocks(parsed);
                            const approvalData = blocks.length > 0 ? this.resolveApprovalBlockData(blocks) : null;

                            // approval blocks（确认卡片）替换整个消息
                            if (approvalData && approvalData.confirmationId) {
                                const blockHtml = await this.renderMessageWithRenderer('card', { html: this.renderBlocks(blocks) }, parsed.meta || {});
                                accumulatedText = blockHtml;
                                lastMessageType = 'richtext';
                                confirmationOverrideActive = true;
                                this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                                    content: blockHtml,
                                    type: 'richtext',
                                    confirmationStatus: 'pending',
                                    confirmationRequired: true,
                                    confirmationResolved: false,
                                    confirmationSubmitting: false,
                                    confirmationContext: this.buildConfirmationContext({
                                        scene,
                                        sceneKey,
                                        conversationId,
                                        clientSessionId
                                    }),
                                    confirmationPayload: this.buildConfirmationPayload({
                                        confirmationId: approvalData.confirmationId,
                                        toolName: approvalData.toolName,
                                        arguments: approvalData.arguments,
                                        ui: approvalData.ui,
                                    })
                                });
                                hasRenderedToolResult = true;
                                this.scrollToBottom();
                                continue;
                            }
                            const msgType = messageContent?.type || parsed?.meta?.type || toolResult?.meta?.type || this.inferTypeFromToolResult(toolResult);
                            lastMessageType = msgType;

                            if (
                                msgType === 'confirmation'
                                || toolResult?.data?.confirmation_required
                                || toolResult?.confirmation_required
                            ) {
                                const confirmationSource = messageContent && typeof messageContent.content === 'object'
                                    ? messageContent.content
                                    : (toolResult?.data || toolResult || {});
                                const confirmationMessage = confirmationSource.confirmation_message || confirmationSource.message || this.t('confirmation.default_message');
                                const confirmationUi = confirmationSource.ui && typeof confirmationSource.ui === 'object'
                                    ? confirmationSource.ui
                                    : null;
                                const confirmationContentData = {
                                    message: confirmationMessage,
                                    ui: confirmationUi,
                                };
                                accumulatedText = await this.renderMessageWithRenderer('confirmation', confirmationContentData, parsed.meta || null);
                                confirmationOverrideActive = true;
                                this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                                    content: accumulatedText,
                                    type: 'richtext',
                                    meta: parsed.meta || null,
                                    confirmationStatus: 'pending',
                                    confirmationRequired: true,
                                    confirmationResolved: false,
                                    confirmationSubmitting: false,
                                    confirmationContext: this.buildConfirmationContext({
                                        scene,
                                        sceneKey,
                                        conversationId,
                                        clientSessionId
                                    }),
                                    confirmationPayload: this.buildConfirmationPayload({
                                        confirmationId: confirmationSource.confirmation_id,
                                        toolName: confirmationSource.tool_name,
                                        arguments: confirmationSource.arguments || null,
                                        ui: confirmationUi,
                                    })
                                });
                                hasRenderedToolResult = true;
                                this.scrollToBottom();
                            }

                            if (!confirmationOverrideActive) {
                                const cardHtml = this.extractToolResultCardHtml(toolResult, messageContent);
                                if (cardHtml) {
                                    accumulatedText = cardHtml;
                                    lastMessageType = 'richtext';
                                    hasRenderedToolResult = true;
                                    this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                                        content: cardHtml,
                                        type: 'richtext',
                                        meta: parsed.meta || null,
                                    });
                                    this.scrollToBottom();
                                    continue;
                                }

                                if (messageContent && messageContent.content !== undefined && messageContent.content !== null) {
                                    const nextContentData = messageContent.content;
                                    let nextContent = '';
                                    if (typeof nextContentData === 'string') {
                                        if (msgType === 'richtext' && this.isTrustedRenderedHtml(nextContentData)) {
                                            nextContent = nextContentData.trim();
                                        } else {
                                            nextContent = await this.renderMessageWithRenderer(msgType, { message: nextContentData }, parsed.meta || {});
                                        }
                                    } else if (nextContentData && typeof nextContentData === 'object') {
                                        const helperCard = this.resolveHelperResultCard(nextContentData);
                                        if (helperCard) {
                                            nextContent = helperCard;
                                        } else {
                                            nextContent = await this.renderMessageWithRenderer(msgType, nextContentData, parsed.meta || {});
                                        }
                                    } else {
                                        nextContent = this.formatStructuredToolResult(nextContentData);
                                    }
                                    if (!nextContent && nextContentData && typeof nextContentData === 'object') {
                                        nextContent = this.formatStructuredToolResult(nextContentData);
                                    }
                                    if (!nextContent) {
                                        nextContent = this.extractToolResultText(toolResult);
                                    }
                                    accumulatedText = nextContent || accumulatedText;

                                    // 非 approval 的 actions blocks（如"应用优化结果"按钮）追加到数据下方
                                    const actionBlocks = blocks.filter(b => b.type === 'actions');
                                    if (actionBlocks.length > 0) {
                                        accumulatedText += this.renderBlocks(actionBlocks);
                                    }

                                    if (this.hasVisibleRenderedContent(nextContent)) {
                                        hasRenderedToolResult = true;
                                    }

                                    if (this.isTrustedRenderedHtml(nextContent)) {
                                        lastMessageType = 'richtext';
                                    }

                                    this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                                        content: accumulatedText,
                                        type: this.isTrustedRenderedHtml(accumulatedText) ? 'richtext' : msgType,
                                    });
                                    this.scrollToBottom();
                                    continue;
                                }

                                const toolResultText = this.extractToolResultText(toolResult);
                                if (toolResultText) {
                                    accumulatedText = toolResultText;
                                    if (toolResult?.data && typeof toolResult.data === 'object') {
                                        const helperCard = this.resolveHelperResultCard(toolResult.data);
                                        if (helperCard) {
                                            accumulatedText = helperCard;
                                        } else if (msgType !== 'text') {
                                            const renderedToolResult = await this.renderMessageWithRenderer(msgType, toolResult.data, parsed.meta || {});
                                            if (this.hasVisibleRenderedContent(renderedToolResult)) {
                                                accumulatedText = renderedToolResult;
                                            }
                                        }
                                    }
                                    this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                                        content: accumulatedText,
                                        type: this.isTrustedRenderedHtml(accumulatedText) ? 'richtext' : msgType,
                                    });
                                    if (this.hasVisibleRenderedContent(accumulatedText)) {
                                        hasRenderedToolResult = true;
                                    }
                                    this.scrollToBottom();
                                }
                            }
                            continue;
                        }

                        if (parsed.type === 'complete' || parsed.type === 'stream_end') {
                            this.rememberConversationId(sceneKey, parsed.conversation_id);
                            const blocks = this.resolveBlocks(parsed);
                            if (blocks.length > 0 && !hasRenderedToolResult) {
                                accumulatedText = await this.renderBlocksMessage(blocks, parsed.meta || null);
                                this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                                    content: accumulatedText,
                                    type: 'richtext',
                                    meta: parsed.meta || null
                                });
                                if (this.hasVisibleRenderedContent(accumulatedText)) {
                                    hasRenderedToolResult = true;
                                }
                                continue;
                            }

                            const messageContent = this.resolveStructuredMessageContent(parsed);
                            if (messageContent) {
                                const contentFromMessage = messageContent.content;
                                let contentText = '';
                                if (typeof contentFromMessage === 'string') {
                                    const resolvedType = messageContent.type || lastMessageType;
                                    if (resolvedType === 'richtext' && this.isTrustedRenderedHtml(contentFromMessage)) {
                                        contentText = contentFromMessage.trim();
                                    } else {
                                        contentText = await this.renderMessageWithRenderer(resolvedType, { message: contentFromMessage }, parsed.meta || {});
                                    }
                                } else if (contentFromMessage && typeof contentFromMessage === 'object') {
                                    const helperCard = this.resolveHelperResultCard(contentFromMessage);
                                    if (helperCard) {
                                        contentText = helperCard;
                                    } else {
                                        contentText = await this.renderMessageWithRenderer(messageContent.type || lastMessageType, contentFromMessage, parsed.meta || {});
                                    }
                                } else {
                                    contentText = this.formatStructuredToolResult(contentFromMessage);
                                }
                                if (contentText && !hasRenderedToolResult) {
                                    accumulatedText = contentText;
                                    this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                                        content: accumulatedText,
                                        type: this.isTrustedRenderedHtml(accumulatedText) ? 'richtext' : (messageContent.type || lastMessageType),
                                        meta: parsed.meta || null
                                    });
                                }
                            }

                            if (confirmationOverrideActive && parsed.conversation_id) {
                                this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                                    confirmationContext: this.buildConfirmationContext({
                                        scene,
                                        sceneKey,
                                        conversationId: parsed.conversation_id,
                                        clientSessionId
                                    })
                                });
                            } else if ((parsed.content || parsed.text) && lastMessageType !== 'richtext' && lastMessageType !== 'image' && !hasRenderedToolResult) {
                                // complete 事件的 text 包含了 LLM 基于工具结果的最终回复
                                // 若本轮已收到 tool_result，则以工具结果为准，不再被 complete.text 覆盖
                                const coercedComplete = this.coerceAssistantMessageContent(parsed.content || parsed.text);
                                if (coercedComplete && typeof coercedComplete === 'object' && coercedComplete.content !== undefined) {
                                    accumulatedText = coercedComplete.content;
                                    this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                                        content: coercedComplete.content,
                                        type: coercedComplete.type || parsed.type || lastMessageType,
                                        meta: parsed.meta || null
                                    });
                                } else {
                                    accumulatedText = coercedComplete;
                                    this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                                        content: accumulatedText,
                                        type: parsed.type || lastMessageType,
                                        meta: parsed.meta || null
                                    });
                                }
                            }
                        }
                    } catch (error) {
                        if (data.trim()) {
                            const coercedFallback = this.coerceAssistantMessageContent(data.trim());
                            if (coercedFallback && typeof coercedFallback === 'object' && coercedFallback.content !== undefined) {
                                accumulatedText = coercedFallback.content;
                                this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, {
                                    content: coercedFallback.content,
                                    type: coercedFallback.type || lastMessageType,
                                });
                            } else {
                                accumulatedText = typeof coercedFallback === 'string' ? coercedFallback : data.trim();
                                this.updateStreamingAssistantMessage(sceneKey, assistantMsg.id, accumulatedText);
                            }
                            this.scrollToBottom();
                        }
                    }
                }
            }

            this.updateStreamingAssistantMessage(
                sceneKey,
                assistantMsg.id,
                {
                    content: accumulatedText.trim() || this.getConversationMessage(sceneKey, assistantMsg.id)?.content || '',
                    type: lastMessageType,
                }
            );
        },

        parseStreamToolResult(result) {
            if (!result) {
                return null;
            }

            if (typeof result === 'string') {
                try {
                    return JSON.parse(result);
                } catch (error) {
                    return result;
                }
            }

            return result;
        },

        resolveStructuredMessageContent(payload) {
            if (!payload || typeof payload !== 'object') {
                return null;
            }

            if (payload.message_content && typeof payload.message_content === 'object') {
                return payload.message_content;
            }

            return null;
        },

        resolveBlocks(payload) {
            const messageContent = this.resolveStructuredMessageContent(payload);
            if (!messageContent || typeof messageContent !== 'object') {
                return [];
            }

            const directBlocks = Array.isArray(messageContent.blocks)
                ? messageContent.blocks
                : (Array.isArray(messageContent.content?.blocks) ? messageContent.content.blocks : []);
            if (directBlocks.length > 0) {
                return directBlocks;
            }

            const metaBlocks = Array.isArray(messageContent.meta?.blocks) ? messageContent.meta.blocks : [];
            return metaBlocks;
        },

        resolveApprovalBlockData(blocks) {
            if (!Array.isArray(blocks) || blocks.length === 0) {
                return null;
            }

            const approval = blocks.find((block) => String(block?.type || '').trim() === 'approval');
            if (!approval || typeof approval !== 'object') {
                return null;
            }

            return {
                confirmationId: approval.confirmation_id || null,
                toolName: approval.tool_name || null,
                arguments: approval.arguments && typeof approval.arguments === 'object' ? approval.arguments : null,
                ui: approval.ui && typeof approval.ui === 'object' ? approval.ui : null,
            };
        },

        renderBlocks(blocks) {
            if (!Array.isArray(blocks) || blocks.length === 0) {
                return '';
            }

            return blocks.map((block) => this.renderSingleBlock(block)).join('');
        },

        async renderBlocksMessage(blocks, meta = null) {
            if (!Array.isArray(blocks) || blocks.length === 0) {
                return '';
            }

            const normalizedBlocks = blocks.filter((block) => block && typeof block === 'object');
            const allText = normalizedBlocks.length > 0
                && normalizedBlocks.every((block) => String(block.type || '').trim() === 'text');

            if (allText) {
                return normalizedBlocks
                    .map((block) => this.sanitizeHtmlByType(this.renderMarkdownText(String(block.text || '')), 'text'))
                    .join('');
            }

            const blockHtml = this.renderBlocks(blocks);
            if (typeof isSelfContainedAiMessageHtml === 'function' && isSelfContainedAiMessageHtml(blockHtml)) {
                return blockHtml;
            }

            return this.renderMessageWithRenderer('card', { html: blockHtml }, meta || {});
        },

        renderSingleBlock(block) {
            if (!block || typeof block !== 'object') {
                return '';
            }

            const type = String(block.type || '').trim();
            if (type === 'text') {
                return this.sanitizeHtmlByType(this.renderMarkdownText(String(block.text || '')), 'text');
            }
            if (type === 'artifact') {
                const title = block.title ? `<div class="ai-block-title">${this.escapeHtml(String(block.title))}</div>` : '';
                if (typeof block.html === 'string' && block.html.trim() !== '') {
                    return `<div class="ai-block ai-block-artifact">${title}${this.repairRichTextInHtml(block.html)}</div>`;
                }
                const data = block.data && typeof block.data === 'object'
                    ? this.renderStructuredMessage(block.data, null, null, block.meta || {})
                    : '';
                return `<div class="ai-block ai-block-artifact">${title}${data}</div>`;
            }
            if (type === 'table') {
                const columns = Array.isArray(block.columns) ? block.columns : [];
                const rows = Array.isArray(block.rows) ? block.rows : [];
                if (typeof TableComponent !== 'undefined' && columns.length > 0 && rows.length > 0) {
                    const items = rows.map((row) => {
                        const item = {};
                        columns.forEach((column) => {
                            if (column && column.key) {
                                item[column.key] = row?.[column.key];
                            }
                        });
                        return item;
                    });
                    const rendered = new TableComponent(null).render({ items }, block.meta || {});
                    return `<div class="ai-block ai-block-table">${rendered}</div>`;
                }
                const th = columns.map((c) => `<th>${this.escapeHtml(String(c.label || c.key || ''))}</th>`).join('');
                const tr = rows.map((row) => {
                    const tds = columns.map((c) => `<td>${this.escapeHtml(String(row?.[c.key] ?? ''))}</td>`).join('');
                    return `<tr>${tds}</tr>`;
                }).join('');
                return `<div class="ai-block ai-block-table message-table"><div class="table-wrapper"><table><thead><tr>${th}</tr></thead><tbody>${tr}</tbody></table></div></div>`;
            }
            if (type === 'approval') {
                return `<div class="ai-block ai-block-approval"><p>${this.escapeHtml(String(block.message || this.t('confirmation.default_message')))}</p></div>`;
            }
            if (type === 'actions') {
                const items = Array.isArray(block.items) ? block.items : [];
                const html = items.map((item) => {
                    const key = String(item?.key || '');
                    const label = this.escapeHtml(String(item?.label || this.t('common.action')));
                    const cls = key === 'confirm' ? 'ai-tool-action-btn-primary ai-tool-action-btn-strong' : 'ai-tool-action-btn-secondary';
                    return `<button type="button" class="ai-tool-action-btn ${cls}" data-confirmation-action="${this.escapeHtml(key)}">${label}</button>`;
                }).join('');
                return `<div class="ai-block ai-block-actions">${html}</div>`;
            }

            return '';
        },

        hasVisibleRenderedContent(html) {
            if (typeof html !== 'string') {
                return false;
            }

            const trimmed = html.trim();
            if (trimmed === '') {
                return false;
            }

            // 去掉单纯的空容器标签（如 <div class="x"></div>），避免它们被误认为有内容
            const withoutEmptyContainers = trimmed.replace(/<(\w+)[^>]*><\/\1>/gi, '').trim();
            if (withoutEmptyContainers === '') {
                return false;
            }

            const plainText = withoutEmptyContainers
                .replace(/<[^>]+>/g, '')
                .replace(/&nbsp;/gi, ' ')
                .trim();
            if (plainText !== '') {
                return true;
            }

            // 无文本但仍有可见结构（表格、图片、按钮等）也算有效渲染
            return /<(table|img|svg|button|input|textarea|details|summary|ul|ol|li|code|pre)\b/i.test(withoutEmptyContainers);
        },

        extractToolResultCardHtml(toolResult, messageContent) {
            if (messageContent?.type === 'richtext' && typeof messageContent.content === 'string') {
                const html = messageContent.content.trim();
                if (this.isTrustedRenderedHtml(html)) {
                    return html;
                }
            }

            const html = toolResult?.data?.html;
            if (typeof html === 'string' && this.isTrustedRenderedHtml(html)) {
                return html.trim();
            }

            return null;
        },

        inferTypeFromToolResult(toolResult) {
            if (!toolResult || typeof toolResult !== 'object') {
                return 'text';
            }

            const allowedTypes = ['text', 'richtext', 'image', 'card', 'table', 'list', 'confirmation', 'markdown', 'blocks'];
            const declaredType = typeof toolResult.meta?.type === 'string' ? toolResult.meta.type.trim() : '';
            if (declaredType && allowedTypes.includes(declaredType)) {
                if (declaredType === 'richtext' || (typeof toolResult.data?.html === 'string' && toolResult.data.html.trim())) {
                    return 'richtext';
                }

                return declaredType;
            }

            if (toolResult.data?.confirmation_required) {
                return 'confirmation';
            }
            if (typeof toolResult.data?.html === 'string') {
                return 'richtext';
            }
            if (toolResult.data?.image_url || toolResult.data?.thumbnail) {
                return 'image';
            }
            if (Array.isArray(toolResult.data?.rows) || Array.isArray(toolResult.data?.columns)) {
                return 'table';
            }
            if (Array.isArray(toolResult.data?.items)) {
                return 'list';
            }
            if (toolResult.success && toolResult.data === null) {
                return 'text';
            }
            return 'text';
        },

        extractToolResultText(toolResult) {
            if (!toolResult) {
                return '';
            }

            const envelopeHtml = this.renderToolResultEnvelope(toolResult);
            if (envelopeHtml) {
                return envelopeHtml;
            }

            if (typeof toolResult === 'string') {
                return toolResult.trim();
            }

            if (toolResult.message && typeof toolResult.message === 'string' && toolResult.message.trim()) {
                return toolResult.message.trim();
            }

            if (toolResult.success === false) {
                return this.t('errors.operation_failed');
            }

            if (toolResult.data === null || toolResult.data === undefined) {
                return '';
            }

            return this.formatStructuredToolResult(toolResult.data);
        },

        formatStructuredToolResult(data) {
            if (typeof this.renderStructuredMessage === 'function') {
                return this.renderStructuredMessage(data);
            }

            if (typeof data === 'string') {
                const trimmed = data.trim();

                if (this.isTrustedRenderedHtml(trimmed)) {
                    return trimmed;
                }

                if ((trimmed.startsWith('{') || trimmed.startsWith('['))) {
                    try {
                        return this.formatStructuredToolResult(JSON.parse(trimmed));
                    } catch (error) {
                        return trimmed;
                    }
                }

                return trimmed;
            }

            if (Array.isArray(data)) {
                if (data.length === 0) {
                    return this.t('errors.no_data_found');
                }
            }

            if (!data || typeof data !== 'object') {
                return String(data || '');
            }

            const envelopeHtml = this.renderToolResultEnvelope(data);
            if (envelopeHtml) {
                return envelopeHtml;
            }

            return this.renderStructuredMessage(data);
        },

        resolveHelperResultCard(data) {
            if (this.isFormHelperResultData(data)) {
                return this.renderFormHelperResultCard(data);
            }

            if (this.isMultiOptimizationResultData(data)) {
                return this.renderMultiOptimizationResultCard(data);
            }

            if (this.isSelectionHelperResultData(data)) {
                return this.renderSelectionHelperResultCard(data);
            }

            return null;
        },

        isFormHelperResultData(data) {
            if (!data || typeof data !== 'object') {
                return false;
            }

            const formHelper = data.form_helper;
            if (!formHelper || typeof formHelper !== 'object') {
                return false;
            }

            const writeTool = String(formHelper.write_tool || '').trim();
            const fields = formHelper.fields;

            return writeTool !== '' && Array.isArray(fields) && fields.length > 0;
        },

        renderFormHelperResultCard(data) {
            const formHelper = data.form_helper && typeof data.form_helper === 'object' ? data.form_helper : {};
            const fields = Array.isArray(formHelper.fields) ? formHelper.fields : [];
            const initialValues = formHelper.initial_values && typeof formHelper.initial_values === 'object'
                ? formHelper.initial_values
                : {};
            const writeTool = this.escapeHtml(String(formHelper.write_tool || ''));
            const formScope = `ai-form-${writeTool || 'helper'}`;
            const title = this.escapeHtml(String(formHelper.title || this.t('confirmation.form_title')));
            const summary = this.escapeHtml(String(formHelper.summary || ''));
            const submitLabel = this.escapeHtml(String(formHelper.submit_label || this.t('common.submit')));
            const cancelLabel = this.escapeHtml(String(formHelper.cancel_label || this.t('common.cancel')));

            const renderSingleField = (field) => {
                const key = String(field.key || '').trim();
                if (!key) {
                    return '';
                }

                const label = this.escapeHtml(String(field.label || key));
                const type = String(field.type || 'text');
                const required = field.required === true;
                const requiredMark = required ? '<span class="ai-form-helper-required" aria-hidden="true">*</span>' : '';
                const placeholder = this.escapeHtml(String(field.placeholder || ''));
                const fieldKey = this.escapeHtml(key);
                const inputId = `${formScope}-${fieldKey}`;
                const suffix = field.suffix ? `<span class="ai-form-helper-suffix">${this.escapeHtml(String(field.suffix))}</span>` : '';
                const resolvedValue = initialValues[key] !== undefined && initialValues[key] !== null
                    ? initialValues[key]
                    : field.default;
                const ariaRequired = required ? ' aria-required="true"' : '';

                if (type === 'textarea') {
                    const value = this.escapeHtml(String(resolvedValue ?? ''));
                    return `<div class="ai-form-helper-field">
                        <label class="ai-form-helper-label" for="${inputId}">${label}${requiredMark}</label>
                        <textarea id="${inputId}" class="ai-form-helper-textarea" data-form-field="${fieldKey}" rows="3" placeholder="${placeholder}"${ariaRequired}>${value}</textarea>
                    </div>`;
                }

                if (type === 'checkbox') {
                    const checked = resolvedValue === true || resolvedValue === 1 || resolvedValue === '1' ? 'checked' : '';
                    return `<div class="ai-form-helper-field ai-form-helper-field--switch">
                        <label class="ai-form-helper-switch" for="${inputId}">
                            <input id="${inputId}" type="checkbox" class="ai-form-helper-switch-input" data-form-field="${fieldKey}" ${checked}${ariaRequired}>
                            <span class="ai-form-helper-switch-track" aria-hidden="true"></span>
                            <span class="ai-form-helper-switch-text">${label}</span>
                        </label>
                    </div>`;
                }

                if (type === 'hidden') {
                    const value = this.escapeHtml(String(resolvedValue ?? ''));
                    return `<input type="hidden" data-form-field="${fieldKey}" value="${value}">`;
                }

                if (type === 'number') {
                    const value = resolvedValue !== undefined && resolvedValue !== null
                        ? this.escapeHtml(String(resolvedValue))
                        : '';
                    const min = field.min !== undefined ? ` min="${this.escapeHtml(String(field.min))}"` : '';
                    const step = field.step !== undefined ? ` step="${this.escapeHtml(String(field.step))}"` : '';
                    const inputMode = String(field.step || '').includes('.') ? 'decimal' : 'numeric';
                    return `<div class="ai-form-helper-field">
                        <label class="ai-form-helper-label" for="${inputId}">${label}${requiredMark}</label>
                        <div class="ai-form-helper-control${suffix ? ' ai-form-helper-control--suffix' : ''}">
                            <input id="${inputId}" type="number" class="ai-form-helper-input" data-form-field="${fieldKey}" value="${value}" placeholder="${placeholder}" inputmode="${inputMode}"${min}${step}${ariaRequired}>
                            ${suffix}
                        </div>
                    </div>`;
                }

                const value = this.escapeHtml(String(resolvedValue ?? ''));
                return `<div class="ai-form-helper-field">
                    <label class="ai-form-helper-label" for="${inputId}">${label}${requiredMark}</label>
                    <input id="${inputId}" type="text" class="ai-form-helper-input" data-form-field="${fieldKey}" value="${value}" placeholder="${placeholder}"${ariaRequired}>
                </div>`;
            };

            const fieldsHtmlParts = [];
            for (let index = 0; index < fields.length; index += 1) {
                const field = fields[index];
                const layout = String(field.layout || '');
                const nextField = fields[index + 1];
                const nextLayout = nextField ? String(nextField.layout || '') : '';

                if (layout === 'half' && nextLayout === 'half') {
                    fieldsHtmlParts.push(`<div class="ai-form-helper-row">${renderSingleField(field)}${renderSingleField(nextField)}</div>`);
                    index += 1;
                    continue;
                }

                fieldsHtmlParts.push(renderSingleField(field));
            }

            return `<div class="ai-human-loop-result ai-form-helper-result" data-form-helper-tool="${writeTool}" data-form-helper-initial="${this.escapeHtml(encodeURIComponent(JSON.stringify(initialValues)))}">
                <div class="ai-form-helper-head">
                    <div class="ai-form-helper-title-row">
                        <span class="ai-form-helper-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                                <line x1="12" y1="22.08" x2="12" y2="12"></line>
                            </svg>
                        </span>
                        <strong>${title}</strong>
                    </div>
                    ${summary ? `<p class="ai-form-helper-summary">${summary}</p>` : ''}
                </div>
                <div class="ai-form-helper-body">${fieldsHtmlParts.join('')}</div>
                <div class="ai-form-helper-actions confirmation-actions">
                    <button type="button" class="btn-confirm ai-form-helper-submit" data-form-helper-action="submit">${submitLabel}</button>
                    <button type="button" class="btn-cancel ai-form-helper-cancel" data-form-helper-action="cancel">${cancelLabel}</button>
                </div>
            </div>`;
        },

        async handleFormHelperAction(button) {
            const action = String(button?.getAttribute('data-form-helper-action') || '').trim();
            const root = button?.closest?.('.ai-form-helper-result');
            if (!root) {
                return;
            }

            if (action === 'cancel') {
                this.handleFormHelperCancelAction(button);
                return;
            }

            if (action !== 'submit') {
                return;
            }

            if (root.getAttribute('data-form-helper-submitting') === '1') {
                return;
            }

            const writeTool = String(root.getAttribute('data-form-helper-tool') || '').trim();
            const formArguments = {};

            root.querySelectorAll('[data-form-field]').forEach((fieldEl) => {
                const key = String(fieldEl.getAttribute('data-form-field') || '').trim();
                if (!key) {
                    return;
                }

                if (fieldEl.type === 'checkbox') {
                    formArguments[key] = fieldEl.checked;
                    return;
                }

                if (fieldEl.type === 'number') {
                    const raw = String(fieldEl.value || '').trim();
                    if (raw !== '') {
                        formArguments[key] = Number(raw);
                    }
                    return;
                }

                const raw = String(fieldEl.value || '').trim();
                if (raw !== '') {
                    formArguments[key] = raw;
                }
            });

            const initialRaw = String(root.getAttribute('data-form-helper-initial') || '').trim();
            if (initialRaw !== '') {
                try {
                    const initialValues = JSON.parse(decodeURIComponent(initialRaw));
                    if (initialValues && typeof initialValues === 'object') {
                        Object.entries(initialValues).forEach(([key, value]) => {
                            if (!(key in formArguments) && value !== undefined && value !== null && value !== '') {
                                formArguments[key] = value;
                            }
                        });
                    }
                } catch (error) {
                    // ignore malformed initial payload
                }
            }

            if (!writeTool) {
                window.alert(this.t('errors.form_config_missing'));
                return;
            }

            const missingRequiredFields = [];
            root.querySelectorAll('[data-form-field][aria-required="true"]').forEach((fieldEl) => {
                const key = String(fieldEl.getAttribute('data-form-field') || '').trim();
                if (!key) {
                    return;
                }

                if (fieldEl.type === 'checkbox') {
                    return;
                }

                if (String(fieldEl.value || '').trim() === '') {
                    missingRequiredFields.push(key);
                }
            });

            if (missingRequiredFields.length > 0) {
                window.alert(this.t('errors.required_fields_missing'));
                return;
            }

            if (this.isCurrentSceneLoading()) {
                return;
            }

            const confirmationPayload = {
                confirmationId: null,
                toolName: writeTool,
                arguments: {
                    ...formArguments,
                    // 表单本身已完成人工采集，跳过后端二次确认卡片
                    __confirmation_bypass: true,
                },
                ui: null,
            };

            root.setAttribute('data-form-helper-submitting', '1');
            const actionButtons = root.querySelectorAll('[data-form-helper-action]');
            actionButtons.forEach((btn) => btn.setAttribute('disabled', 'disabled'));

            try {
                await this.sendMessage('', {
                    ...this.buildCurrentRequestContext(),
                    confirmationPayload,
                    confirmationAction: 'confirm',
                });
            } finally {
                root.removeAttribute('data-form-helper-submitting');
            }
        },

        handleFormHelperCancelAction(button) {
            const root = button?.closest?.('.ai-form-helper-result');
            if (!root) {
                return;
            }

            root.querySelectorAll('[data-form-field]').forEach((fieldEl) => {
                fieldEl.setAttribute('disabled', 'disabled');
            });

            root.querySelectorAll('[data-form-helper-action]').forEach((btn) => {
                btn.setAttribute('disabled', 'disabled');
            });

            const cancelBtn = root.querySelector('[data-form-helper-action="cancel"]');
            if (cancelBtn) {
                cancelBtn.textContent = this.t('common.cancelled');
            }
        },

        isSelectionHelperResultData(data) {
            if (!data || typeof data !== 'object') {
                return false;
            }

            const hil = data.selection_helper;
            if (!hil || typeof hil !== 'object') {
                return false;
            }

            const writeTool = String(hil.write_tool || '').trim();
            const writeArguments = hil.write_arguments;
            const valueKey = String(hil.write_value_key || '').trim();
            const candidatesKey = String(hil.value_candidates_key || '').trim();

            return writeTool !== '' && valueKey !== '' && candidatesKey !== '' && writeArguments && typeof writeArguments === 'object';
        },

        isMultiOptimizationResultData(data) {
            if (!data || typeof data !== 'object') {
                return false;
            }

            if (data.multi_optimization !== true) {
                return false;
            }

            return Array.isArray(data.items) && data.items.length > 0 && data.items.every((item) => this.isSelectionHelperResultData(item));
        },

        renderMultiOptimizationResultCard(data) {
            const items = Array.isArray(data.items) ? data.items : [];

            return items.map((item) => this.renderSelectionHelperResultCard(item)).join('');
        },

        messageIndicatesHumanInLoopWriteCommitted(message) {
            if (!message || message.role !== 'assistant') {
                return false;
            }

            const parts = [];
            if (typeof message.content === 'string') {
                parts.push(message.content);
            }

            const messageContent = message.message_content;
            if (messageContent && typeof messageContent === 'object') {
                if (typeof messageContent.content === 'string') {
                    parts.push(messageContent.content);
                }
                if (messageContent.meta?.summary) {
                    parts.push(String(messageContent.meta.summary));
                }
            }

            if (message.meta?.summary) {
                parts.push(String(message.meta.summary));
            }

            if (message.tool_meta?.message) {
                parts.push(String(message.tool_meta.message));
            }

            const plain = parts.join(' ').replace(/<[^>]*>/g, ' ').trim();
            return /已确认写入：|已确认更新商品|已确认创建商品|已确认更新订单|订单状态已更新|已确认创建客户|已确认更新客户|已确认删除客户|已确认删除商品|已确认创建退款|已确认移除客户收藏|已确认添加客户收藏|操作已成功执行|」创建成功。/.test(plain);
        },

        humanInLoopResolvedStatusFromMessage(message) {
            if (!message || typeof message !== 'object') {
                return '';
            }

            const direct = String(message.meta?.human_in_loop_resolved || '').trim();
            if (direct) {
                return direct;
            }

            const fromMessageContent = String(message.message_content?.meta?.human_in_loop_resolved || '').trim();
            if (fromMessageContent) {
                return fromMessageContent;
            }

            const fromToolMeta = String(message.tool_meta?.data?._human_in_loop_resolved || '').trim();
            if (fromToolMeta) {
                return fromToolMeta;
            }

            return '';
        },

        messageContentHasHumanInLoopCard(content) {
            return typeof content === 'string' && content.includes('ai-human-loop-result');
        },

        didLastHumanInLoopWriteSucceed(sceneKey) {
            const sceneMessages = this.conversations[sceneKey] || [];
            const lastAssistant = [...sceneMessages].reverse().find((message) => {
                return message.role === 'assistant' && !message.streaming;
            });

            return this.messageIndicatesHumanInLoopWriteCommitted(lastAssistant);
        },

        applyHumanInLoopResolvedDomState(root, status = 'confirmed') {
            if (!root) {
                return;
            }

            root.setAttribute('data-human-in-loop-resolved', status);
            root.removeAttribute('data-human-in-loop-submitting');

            root.querySelectorAll('[data-human-in-loop-action]').forEach((btn) => {
                btn.setAttribute('disabled', 'disabled');
            });
            root.querySelectorAll('.ai-human-loop-manual-input, input[type="radio"]').forEach((el) => {
                el.setAttribute('disabled', 'disabled');
            });

            const confirmBtn = root.querySelector('[data-human-in-loop-action="confirm"]');
            if (confirmBtn && status === 'confirmed') {
                confirmBtn.textContent = this.t('common.confirmed');
            }

            const cancelBtn = root.querySelector('[data-human-in-loop-action="cancel"]');
            if (cancelBtn && status === 'cancelled') {
                cancelBtn.textContent = this.t('common.cancelled');
            }
        },

        humanInLoopRootMatchesScope(root, scope) {
            if (!root || !scope || typeof scope !== 'object') {
                return true;
            }

            const writeTool = String(scope.writeTool || '').trim();
            const writeField = String(scope.writeField || '').trim();
            const productId = String(scope.productId || '').trim();

            if (writeTool && String(root.getAttribute('data-human-in-loop-tool') || '').trim() !== writeTool) {
                return false;
            }

            if (writeField && String(root.getAttribute('data-human-in-loop-field') || '').trim() !== writeField) {
                return false;
            }

            if (productId && String(root.getAttribute('data-human-in-loop-product-id') || '').trim() !== productId) {
                return false;
            }

            return true;
        },

        markHumanInLoopResultResolved(html, status = 'confirmed', scope = null) {
            if (typeof html !== 'string' || !html.includes('ai-human-loop-result')) {
                return html;
            }

            if (typeof document === 'undefined') {
                return html;
            }

            const wrapper = document.createElement('div');
            wrapper.innerHTML = html;
            let matched = false;

            wrapper.querySelectorAll('.ai-human-loop-result:not(.ai-form-helper-result)').forEach((root) => {
                if (root.getAttribute('data-human-in-loop-resolved')) {
                    return;
                }

                if (!this.humanInLoopRootMatchesScope(root, scope)) {
                    return;
                }

                this.applyHumanInLoopResolvedDomState(root, status);
                matched = true;
            });

            return matched ? wrapper.innerHTML : html;
        },

        applyHumanInLoopResolvedStateToMessages(messages) {
            if (!Array.isArray(messages) || messages.length === 0) {
                return messages;
            }

            return messages.map((message, index) => {
                if (message.role !== 'assistant') {
                    return message;
                }

                const resolvedFromMeta = this.humanInLoopResolvedStatusFromMessage(message);
                const content = typeof message.content === 'string' ? message.content : '';

                if (resolvedFromMeta && this.messageContentHasHumanInLoopCard(content)) {
                    const resolvedFields = Array.isArray(message.meta?.human_in_loop_resolved_fields)
                        ? message.meta.human_in_loop_resolved_fields.map((field) => String(field)).filter(Boolean)
                        : [];

                    if (resolvedFields.length > 0) {
                        let updatedContent = content;
                        resolvedFields.forEach((field) => {
                            updatedContent = this.markHumanInLoopResultResolved(updatedContent, resolvedFromMeta, {
                                writeField: field,
                            });
                        });

                        return {
                            ...message,
                            content: updatedContent,
                        };
                    }

                    return {
                        ...message,
                        content: this.markHumanInLoopResultResolved(content, resolvedFromMeta),
                    };
                }

                if (!this.messageContentHasHumanInLoopCard(content)) {
                    return message;
                }

                const hasWriteCommit = messages.slice(index + 1).some((later) => {
                    return this.messageIndicatesHumanInLoopWriteCommitted(later);
                });

                if (!hasWriteCommit) {
                    return message;
                }

                const cardCount = (content.match(/class="ai-human-loop-result"/g) || []).length;
                if (cardCount > 1) {
                    return message;
                }

                return {
                    ...message,
                    content: this.markHumanInLoopResultResolved(content, 'confirmed'),
                    meta: {
                        ...(message.meta && typeof message.meta === 'object' ? message.meta : {}),
                        human_in_loop_resolved: 'confirmed',
                    },
                };
            });
        },

        persistHumanInLoopResolvedToConversation(sceneKey, root, status = 'confirmed') {
            const writeTool = String(root?.getAttribute('data-human-in-loop-tool') || '').trim();
            const writeField = String(root?.getAttribute('data-human-in-loop-field') || '').trim();
            const productId = String(root?.getAttribute('data-human-in-loop-product-id') || '').trim();
            const scope = { writeTool, writeField, productId };
            const sceneMessages = this.conversations[sceneKey];
            if (!Array.isArray(sceneMessages)) {
                return;
            }

            for (let i = sceneMessages.length - 1; i >= 0; i--) {
                const message = sceneMessages[i];
                if (message.role !== 'assistant') {
                    continue;
                }

                const content = typeof message.content === 'string' ? message.content : '';
                if (!content.includes('ai-human-loop-result')) {
                    continue;
                }

                if (writeField && content.includes(`data-human-in-loop-field="${writeField}"`) === false) {
                    continue;
                }

                const matchesTool = !writeTool || content.includes(`data-human-in-loop-tool="${writeTool}"`);
                const matchesProduct = !productId || content.includes(`data-human-in-loop-product-id="${productId}"`);
                if (!matchesTool || !matchesProduct) {
                    continue;
                }

                const resolvedFields = Array.isArray(message.meta?.human_in_loop_resolved_fields)
                    ? message.meta.human_in_loop_resolved_fields.map((field) => String(field)).filter(Boolean)
                    : [];
                if (writeField && !resolvedFields.includes(writeField)) {
                    resolvedFields.push(writeField);
                }

                sceneMessages[i] = {
                    ...message,
                    content: this.markHumanInLoopResultResolved(content, status, scope),
                    meta: {
                        ...(message.meta && typeof message.meta === 'object' ? message.meta : {}),
                        human_in_loop_resolved: status,
                        human_in_loop_resolved_fields: resolvedFields,
                    },
                };

                if (this.getConversationStorageKey(this.currentView) === sceneKey) {
                    this.messages = sceneMessages;
                }

                break;
            }
        },

        renderSelectionHelperResultCard(data) {
            const hil = data.selection_helper && typeof data.selection_helper === 'object' ? data.selection_helper : {};
            const valueKey = String(hil.write_value_key || 'selected_optimized');
            const candidatesKey = String(hil.value_candidates_key || 'optimized_options');
            const previewKey = String(hil.value_preview_key || 'optimized');
            const valueLabel = this.escapeHtml(String(hil.value_label || this.t('confirmation.value_label')));
            const candidatesLabel = this.escapeHtml(String(hil.candidates_label || this.t('confirmation.candidates_label')));
            const manualInputLabel = this.escapeHtml(String(hil.manual_input_label || this.t('confirmation.manual_input_label')));
            const confirmButtonLabel = this.escapeHtml(this.t('common.confirm'));
            const summary = this.escapeHtml(String(hil.summary || this.t('confirmation.write_summary')));
            const writeTool = this.escapeHtml(String(hil.write_tool || ''));
            const writeValueKey = this.escapeHtml(valueKey);
            const writeArguments = this.escapeHtml(encodeURIComponent(JSON.stringify(hil.write_arguments || {})));
            const writeProductId = this.escapeHtml(String((hil.write_arguments && hil.write_arguments.product_id) || ''));
            const writeField = this.escapeHtml(String((hil.write_arguments && hil.write_arguments.optimize_field) || data.field || ''));

            const previewRaw = String(data[previewKey] || '');
            const originalRaw = String(data.original || '');
            const preview = this.escapeHtml(previewRaw);
            const options = Array.isArray(data[candidatesKey])
                ? data[candidatesKey].filter((item) => typeof item === 'string' && item.trim() !== '')
                : [];
            const defaultIndex = this.resolveHumanInLoopDefaultCandidateIndex(options, previewRaw, originalRaw);
            const optionGroupName = this.escapeHtml(this.buildHumanInLoopOptionGroupName({
                writeTool: String(hil.write_tool || ''),
                writeField: String((hil.write_arguments && hil.write_arguments.optimize_field) || data.field || ''),
                productId: String((hil.write_arguments && hil.write_arguments.product_id) || data.product_id || ''),
                valueKey,
            }));
            const encodedCandidates = this.escapeHtml(encodeURIComponent(JSON.stringify(options)));

            const optionsHtml = options.length > 0
                ? options.map((item, index) => {
                    const value = this.escapeHtml(String(index));
                    const checked = index === defaultIndex ? 'checked' : '';
                    const label = this.escapeHtml(String(item));
                    return `<label class="ai-human-loop-option">
                        <input type="radio" name="${optionGroupName}" value="${value}" ${checked}>
                        <span>${label}</span>
                    </label>`;
                }).join('')
                : `<div class="ai-human-loop-empty">${this.escapeHtml(this.t('confirmation.no_candidates'))}</div>`;

            const html = `<div class="ai-human-loop-result" data-human-in-loop-tool="${writeTool}" data-human-in-loop-value-key="${writeValueKey}" data-human-in-loop-field="${writeField}" data-human-in-loop-arguments="${writeArguments}" data-human-in-loop-product-id="${writeProductId}" data-human-in-loop-candidates="${encodedCandidates}" data-human-in-loop-original="${this.escapeHtml(encodeURIComponent(originalRaw))}">
                <div class="ai-human-loop-head">
                    <strong>${this.escapeHtml(this.t('confirmation.pending_write'))}</strong>
                    <span>${summary}</span>
                </div>
                <div class="ai-human-loop-body">
                    <div class="ai-human-loop-section">
                        <div class="ai-human-loop-label">${valueLabel}</div>
                        <div class="ai-human-loop-text">${preview || '-'}</div>
                    </div>
                    <div class="ai-human-loop-section">
                        <div class="ai-human-loop-label">${candidatesLabel}</div>
                        <div class="ai-human-loop-options">${optionsHtml}</div>
                    </div>
                    <div class="ai-human-loop-section">
                        <div class="ai-human-loop-label">${manualInputLabel}</div>
                        <textarea class="ai-human-loop-manual-input" rows="3" placeholder="${this.escapeHtml(this.t('confirmation.manual_placeholder'))}"></textarea>
                    </div>
                </div>
                <div class="ai-human-loop-actions confirmation-actions">
                    <button type="button" class="btn-confirm" data-human-in-loop-action="confirm">${confirmButtonLabel}</button>
                    <button type="button" class="btn-cancel" data-human-in-loop-action="cancel">${this.escapeHtml(this.t('common.cancel'))}</button>
                </div>
            </div>`;

            const resolved = String(data._human_in_loop_resolved || '').trim();
            if (resolved) {
                return this.markHumanInLoopResultResolved(html, resolved);
            }

            return html;
        },

        async handleHumanInLoopAction(button) {
            const action = String(button?.getAttribute('data-human-in-loop-action') || '').trim();
            if (action === 'cancel') {
                this.handleHumanInLoopCancelAction(button);
                return;
            }

            await this.handleHumanInLoopConfirmAction(button);
        },

        async handleHumanInLoopConfirmAction(button) {
            const root = button?.closest?.('.ai-human-loop-result:not(.ai-form-helper-result)');
            if (!root) {
                return;
            }
            if (root.getAttribute('data-human-in-loop-submitting') === '1') {
                return;
            }
            if (root.getAttribute('data-human-in-loop-resolved')) {
                return;
            }

            const writeTool = String(root.getAttribute('data-human-in-loop-tool') || '').trim();
            const writeValueKey = String(root.getAttribute('data-human-in-loop-value-key') || '').trim();
            const argumentsRaw = root.getAttribute('data-human-in-loop-arguments') || '';
            let decodedArgumentsRaw = '{}';
            if (argumentsRaw) {
                try {
                    decodedArgumentsRaw = decodeURIComponent(argumentsRaw);
                } catch (e) {
                    decodedArgumentsRaw = argumentsRaw;
                }
            }
            let writeArguments = {};
            try {
                writeArguments = JSON.parse(decodedArgumentsRaw);
            } catch (e) {
                writeArguments = {};
            }
            if ((!writeArguments || typeof writeArguments !== 'object' || !writeArguments.product_id) && root.getAttribute('data-human-in-loop-product-id')) {
                writeArguments = {
                    ...(writeArguments && typeof writeArguments === 'object' ? writeArguments : {}),
                    product_id: Number(root.getAttribute('data-human-in-loop-product-id')),
                };
            }

            const manualInput = root.querySelector('.ai-human-loop-manual-input');
            const manualValue = (manualInput?.value || '').trim();
            const selectedRadio = root.querySelector('input[type="radio"]:checked');
            const selectedValue = this.resolveHumanInLoopSelectedCandidateValue(root, selectedRadio);

            let finalValue = manualValue || selectedValue;
            if (!manualValue && finalValue) {
                const originalRaw = root.getAttribute('data-human-in-loop-original') || '';
                let originalValue = '';
                try {
                    originalValue = decodeURIComponent(originalRaw);
                } catch (e) {
                    originalValue = originalRaw;
                }
                if (originalValue.trim() !== '' && finalValue.trim() === originalValue.trim()) {
                    const fallback = this.resolveHumanInLoopFallbackCandidateValue(root, originalValue.trim());
                    if (fallback) {
                        finalValue = fallback;
                    }
                }
            }

            if (!writeTool || !writeValueKey) {
                window.alert(this.t('errors.write_config_missing'));
                return;
            }
            if (!writeArguments || typeof writeArguments !== 'object' || !writeArguments.product_id) {
                window.alert(this.t('errors.product_id_missing'));
                return;
            }

            if (!finalValue) {
                window.alert(this.t('errors.write_content_required'));
                return;
            }
            if (this.isCurrentSceneLoading()) {
                return;
            }

            const confirmationPayload = {
                confirmationId: null,
                toolName: writeTool,
                arguments: {
                    ...(writeArguments && typeof writeArguments === 'object' ? writeArguments : {}),
                    [writeValueKey]: finalValue,
                    // 人在闭环卡片已完成一次人工确认，提交时跳过通用二次确认
                    __confirmation_bypass: true,
                },
                ui: null,
            };

            const requestContext = this.buildCurrentRequestContext();
            const sceneKey = requestContext.sceneKey || this.getConversationStorageKey(this.currentView);
            root.setAttribute('data-human-in-loop-submitting', '1');
            const actionButtons = root.querySelectorAll('[data-human-in-loop-action]');
            actionButtons.forEach((btn) => btn.setAttribute('disabled', 'disabled'));

            let writeSucceeded = false;
            try {
                await this.sendMessage('', {
                    ...requestContext,
                    confirmationPayload,
                    confirmationAction: 'confirm',
                });
                writeSucceeded = this.didLastHumanInLoopWriteSucceed(sceneKey);
            } finally {
                root.removeAttribute('data-human-in-loop-submitting');
            }

            if (writeSucceeded) {
                this.applyHumanInLoopResolvedDomState(root, 'confirmed');
                this.persistHumanInLoopResolvedToConversation(sceneKey, root, 'confirmed');
                this.saveCurrentConversation();
                return;
            }

            actionButtons.forEach((btn) => btn.removeAttribute('disabled'));
        },

        buildHumanInLoopOptionGroupName({ writeTool, writeField, productId, valueKey }) {
            const parts = [
                writeTool || 'tool',
                writeField || 'field',
                productId || 'product',
                valueKey || 'value',
            ];

            return `human-loop-option-${parts.join('-')}`;
        },

        resolveHumanInLoopDefaultCandidateIndex(options, optimized, original) {
            if (!Array.isArray(options) || options.length === 0) {
                return -1;
            }

            const normalizedOptimized = String(optimized || '').trim();
            const normalizedOriginal = String(original || '').trim();

            if (normalizedOptimized !== '') {
                const optimizedIndex = options.findIndex((item) => String(item).trim() === normalizedOptimized);
                if (optimizedIndex >= 0) {
                    return optimizedIndex;
                }
            }

            if (normalizedOriginal !== '') {
                const changedIndex = options.findIndex((item) => String(item).trim() !== normalizedOriginal);
                if (changedIndex >= 0) {
                    return changedIndex;
                }
            }

            return 0;
        },

        decodeHumanInLoopCandidates(root) {
            const encoded = root?.getAttribute?.('data-human-in-loop-candidates') || '';
            if (!encoded) {
                return [];
            }

            try {
                const parsed = JSON.parse(decodeURIComponent(encoded));
                return Array.isArray(parsed)
                    ? parsed.filter((item) => typeof item === 'string' && item.trim() !== '')
                    : [];
            } catch (e) {
                return [];
            }
        },

        resolveHumanInLoopSelectedCandidateValue(root, selectedRadio) {
            const candidates = this.decodeHumanInLoopCandidates(root);
            if (!selectedRadio || candidates.length === 0) {
                return '';
            }

            const index = Number.parseInt(String(selectedRadio.value || ''), 10);
            if (!Number.isInteger(index) || index < 0 || index >= candidates.length) {
                return '';
            }

            return String(candidates[index] || '').trim();
        },

        resolveHumanInLoopFallbackCandidateValue(root, originalValue) {
            const candidates = this.decodeHumanInLoopCandidates(root);
            const fallback = candidates.find((item) => String(item).trim() !== '' && String(item).trim() !== originalValue);

            return fallback ? String(fallback).trim() : '';
        },

        async handleHumanInLoopCancelAction(button) {
            const root = button?.closest?.('.ai-human-loop-result:not(.ai-form-helper-result)');
            if (!root) {
                return;
            }
            if (root.getAttribute('data-human-in-loop-resolved')) {
                return;
            }
            if (root.getAttribute('data-human-in-loop-submitting') === '1') {
                return;
            }
            if (this.isCurrentSceneLoading()) {
                return;
            }

            const writeTool = String(root.getAttribute('data-human-in-loop-tool') || '').trim();
            const argumentsRaw = root.getAttribute('data-human-in-loop-arguments') || '';
            let decodedArgumentsRaw = '{}';
            if (argumentsRaw) {
                try {
                    decodedArgumentsRaw = decodeURIComponent(argumentsRaw);
                } catch (e) {
                    decodedArgumentsRaw = argumentsRaw;
                }
            }
            let writeArguments = {};
            try {
                writeArguments = JSON.parse(decodedArgumentsRaw);
            } catch (e) {
                writeArguments = {};
            }
            if ((!writeArguments || typeof writeArguments !== 'object' || !writeArguments.product_id) && root.getAttribute('data-human-in-loop-product-id')) {
                writeArguments = {
                    ...(writeArguments && typeof writeArguments === 'object' ? writeArguments : {}),
                    product_id: Number(root.getAttribute('data-human-in-loop-product-id')),
                };
            }

            const confirmationPayload = {
                confirmationId: null,
                toolName: writeTool || 'product_optimization',
                arguments: {
                    ...(writeArguments && typeof writeArguments === 'object' ? writeArguments : {}),
                    __confirmation_bypass: true,
                    __confirmation_action: 'cancel',
                },
                ui: null,
            };

            const requestContext = this.buildCurrentRequestContext();
            const sceneKey = requestContext.sceneKey || this.getConversationStorageKey(this.currentView);
            root.setAttribute('data-human-in-loop-submitting', '1');
            const actionButtons = root.querySelectorAll('[data-human-in-loop-action]');
            actionButtons.forEach((btn) => btn.setAttribute('disabled', 'disabled'));

            try {
                await this.sendMessage('', {
                    ...requestContext,
                    confirmationPayload,
                    confirmationAction: 'cancel',
                });
                this.applyHumanInLoopResolvedDomState(root, 'cancelled');
                this.persistHumanInLoopResolvedToConversation(sceneKey, root, 'cancelled');
                this.saveCurrentConversation();
            } finally {
                root.removeAttribute('data-human-in-loop-submitting');
                actionButtons.forEach((btn) => btn.removeAttribute('disabled'));
            }
        },

        resolveStructuredCardTitle(data) {
            if (!data || typeof data !== 'object') {
                return this.t('common.result');
            }

            const titleCandidates = [data.title, data.field_name, data.name];
            for (const candidate of titleCandidates) {
                if (typeof candidate === 'string' && candidate.trim() !== '') {
                    return candidate.trim();
                }
            }

            return this.t('common.result');
        },

        renderGenericStructuredCard(data, title = null) {
            const cardTitle = title || this.t('common.result');
            const payload = (data && typeof data === 'object') ? data : { value: data };
            const entries = Object.entries(payload).filter(([key]) => !String(key).startsWith('_'));

            let html = `<div class="ai-generic-result-card">`;
            html += `<div class="ai-generic-result-header"><strong>${this.escapeHtml(cardTitle)}</strong></div>`;
            html += `<div class="ai-generic-result-body">`;

            entries.forEach(([key, value]) => {
                const label = this.humanizeDataKey(key);
                const rendered = this.renderGenericValue(key, value);
                html += `<div class="ai-generic-result-row">`;
                html += `<div class="ai-generic-result-label">${this.escapeHtml(label)}</div>`;
                html += `<div class="ai-generic-result-value">${rendered}</div>`;
                html += `</div>`;
            });

            html += `</div></div>`;
            return html;
        },

        renderGenericValue(key, value) {
            if (value === null || value === undefined) {
                return '<span class="ai-generic-result-empty">-</span>';
            }

            if (typeof value === 'string') {
                const trimmed = String(this.humanizeFieldValue(key, value)).trim();
                if (this.looksLikeHtmlSnippet(trimmed)) {
                    return this.renderOptimizationOriginalContent(trimmed);
                }
                return this.escapeHtml(trimmed || '-');
            }

            if (typeof value === 'number' || typeof value === 'boolean') {
                return this.escapeHtml(String(this.humanizeFieldValue(key, value)));
            }

            if (Array.isArray(value)) {
                if (value.length === 0) {
                    return '<span class="ai-generic-result-empty">-</span>';
                }

                const listItems = value.map((item) => `<li>${this.renderGenericValue('', item)}</li>`).join('');
                return `<ul class="ai-generic-result-list">${listItems}</ul>`;
            }

            if (typeof value === 'object') {
                const inner = Object.entries(value)
                    .filter(([k]) => !String(k).startsWith('_'))
                    .map(([k, v]) => {
                        return `<div class="ai-generic-result-kv"><span>${this.escapeHtml(this.humanizeDataKey(k))}</span><span>${this.renderGenericValue(k, v)}</span></div>`;
                    })
                    .join('');

                return `<div class="ai-generic-result-nested">${inner || '<span class="ai-generic-result-empty">-</span>'}</div>`;
            }

            return this.escapeHtml(String(this.humanizeFieldValue(key, value)));
        },

        humanizeFieldValue(key, value) {
            if (typeof AiFieldLabels !== 'undefined') {
                return AiFieldLabels.humanizeValue(key, value);
            }

            if (typeof value === 'boolean') {
                return value ? this.t('common.yes') : this.t('common.no');
            }

            return value;
        },

        humanizeDataKey(key) {
            if (typeof AiFieldLabels !== 'undefined') {
                return AiFieldLabels.humanizeKey(key);
            }

            const normalized = String(key || '').trim();
            return normalized.replace(/[_-]/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
        },

        renderOptimizationOriginalContent(original) {
            const raw = String(original || '').trim();
            if (!raw) {
                return this.t('empty.raw_content');
            }

            if (!this.looksLikeHtmlSnippet(raw)) {
                return this.escapeHtml(raw);
            }

            const imgCount = (raw.match(/<img\b/gi) || []).length;
            const textOnly = this.extractTextFromHtml(raw);
            const textPreview = textOnly ? this.escapeHtml(textOnly.slice(0, 120)) : this.escapeHtml(this.t('empty.rich_text_hint'));
            const imageCountLabel = this.escapeHtml(this.t('empty.image_count', { count: imgCount }));

            return `
                <div class="ai-raw-summary">
                    <span class="ai-raw-badge">${this.escapeHtml(this.t('empty.rich_text_badge'))}</span>
                    <span class="ai-raw-badge">${imageCountLabel}</span>
                </div>
                <div class="ai-raw-preview">${textPreview}${textOnly.length > 120 ? '...' : ''}</div>
                <details class="ai-raw-details">
                    <summary>${this.escapeHtml(this.t('empty.view_raw_html'))}</summary>
                    <pre>${this.escapeHtml(raw)}</pre>
                </details>
            `;
        },

        looksLikeHtmlSnippet(text) {
            return /<\/?[a-z][\s\S]*>/i.test(text);
        },

        extractTextFromHtml(html) {
            const div = document.createElement('div');
            div.innerHTML = html;
            return (div.textContent || div.innerText || '').replace(/\s+/g, ' ').trim();
        },

        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        },

        humanizeKey(key) {
            if (typeof AiFieldLabels !== 'undefined') {
                return AiFieldLabels.humanizeKey(key);
            }

            return String(key || '').replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
        },

        async normalizeAssistantMessage(message) {
            if (!message || message.role !== 'assistant') {
                return message;
            }

            const blocks = this.resolveBlocks(message);
            if (blocks.length > 0) {
                const renderedHtml = await this.renderBlocksMessage(blocks, message.meta || {});
                return {
                    ...message,
                    type: 'richtext',
                    content: renderedHtml,
                };
            }

            const messageContent = this.resolveStructuredMessageContent(message) || (message.meta && message.meta.message_content ? message.meta.message_content : null);
            if (messageContent) {
                const mcType = this.normalizeMessageType(messageContent.type || 'text');
                const mcContent = messageContent.content;

                if (mcType === 'richtext' && typeof mcContent === 'string' && mcContent.trim() !== '') {
                    const inlineHtml = mcContent.trim();
                    if (this.isTrustedRenderedHtml(inlineHtml) || this.isInlineRichTextFragment(inlineHtml)) {
                        return {
                            ...message,
                            type: 'richtext',
                            content: this.repairRichTextInHtml(inlineHtml),
                        };
                    }
                }

                if (mcType === 'richtext' && mcContent && typeof mcContent === 'object' && typeof mcContent.html === 'string') {
                    const htmlContent = mcContent.html.trim();
                    if (typeof isSelfContainedAiMessageHtml === 'function' && isSelfContainedAiMessageHtml(htmlContent)) {
                        return {
                            ...message,
                            type: 'richtext',
                            content: this.repairRichTextInHtml(htmlContent),
                        };
                    }
                    const renderedHtml = await this.renderMessageWithRenderer('card', { html: htmlContent }, messageContent.meta || message.meta || {});
                    return {
                        ...message,
                        type: 'richtext',
                        content: renderedHtml,
                    };
                }

                if (mcType === 'card' && mcContent && typeof mcContent === 'object' && typeof mcContent.html === 'string') {
                    const renderedHtml = this.repairRichTextInHtml(mcContent.html);
                    return {
                        ...message,
                        type: 'richtext',
                        content: renderedHtml,
                    };
                }

                if (mcType === 'image' && mcContent && typeof mcContent === 'object' && (mcContent.image_url || mcContent.url)) {
                    const renderedHtml = await this.renderMessageWithRenderer('image', mcContent, messageContent.meta || message.meta || {});
                    return {
                        ...message,
                        type: 'richtext',
                        content: renderedHtml,
                    };
                }

                if (mcContent !== null && mcContent !== undefined) {
                    let formattedContent = '';
                    const normalizedMcContent = this.coerceAssistantMessageContent(mcContent);
                    if (normalizedMcContent && typeof normalizedMcContent === 'object' && normalizedMcContent.content !== undefined) {
                        return {
                            ...message,
                            type: normalizedMcContent.type || (this.isTrustedRenderedHtml(normalizedMcContent.content) ? 'richtext' : mcType),
                            content: normalizedMcContent.content,
                        };
                    }

                    const coercedMcContent = normalizedMcContent;
                    if (typeof coercedMcContent === 'string') {
                        formattedContent = await this.renderMessageWithRenderer(mcType, { message: coercedMcContent }, messageContent.meta || message.meta || {});
                    } else if (mcType === 'table' || mcType === 'list' || mcType === 'card' || mcType === 'confirmation') {
                        formattedContent = await this.renderMessageWithRenderer(mcType, mcContent, messageContent.meta || message.meta || {});
                        const helperCard = this.resolveHelperResultCard(mcContent);
                        if ((mcType === 'table' || mcType === 'card') && helperCard) {
                            formattedContent = helperCard;
                        }
                    } else {
                        formattedContent = this.formatStructuredToolResult(mcContent);
                    }
                    return {
                        ...message,
                        type: this.isTrustedRenderedHtml(formattedContent) ? 'richtext' : mcType,
                        content: formattedContent || message.content,
                    };
                }
            }

            // 兼容兜底：历史旧数据无 message_content 时，回退到 tool_meta
            if (message.tool_meta && message.tool_meta.type) {
                const toolMeta = message.tool_meta;
                const msgType = toolMeta.type;
                const data = toolMeta.data;

                if (msgType === 'richtext' && data && typeof data.html === 'string') {
                    const htmlContent = data.html.trim();
                    if (this.isTrustedRenderedHtml(htmlContent)) {
                        return {
                            ...message,
                            type: 'richtext',
                            content: htmlContent,
                        };
                    }
                    const renderedHtml = await this.renderMessageWithRenderer('card', { html: data.html }, message.meta || {});
                    return {
                        ...message,
                        type: 'richtext',
                        content: renderedHtml,
                    };
                }

                if (msgType === 'image' && data && (data.image_url || data.url)) {
                    const renderedHtml = await this.renderMessageWithRenderer('image', data, message.meta || {});
                    return {
                        ...message,
                        type: 'richtext',
                        content: renderedHtml,
                    };
                }

                if (data !== null && data !== undefined) {
                    const formattedContent = this.formatStructuredToolResult(data);
                    const coerced = this.coerceAssistantMessageContent(formattedContent || toolMeta.message || message.content);
                    if (coerced && typeof coerced === 'object' && coerced.content !== undefined) {
                        return {
                            ...message,
                            type: coerced.type || (this.isTrustedRenderedHtml(coerced.content) ? 'richtext' : msgType),
                            content: coerced.content,
                        };
                    }

                    return {
                        ...message,
                        type: this.isTrustedRenderedHtml(coerced) ? 'richtext' : msgType,
                        content: coerced || toolMeta.message || message.content,
                    };
                }

                const fallbackContent = toolMeta.message || message.content;
                const coercedFallback = this.coerceAssistantMessageContent(fallbackContent);
                if (coercedFallback && typeof coercedFallback === 'object' && coercedFallback.content !== undefined) {
                    return {
                        ...message,
                        type: coercedFallback.type || (this.isTrustedRenderedHtml(coercedFallback.content) ? 'richtext' : msgType),
                        content: coercedFallback.content,
                    };
                }

                return {
                    ...message,
                    type: this.isTrustedRenderedHtml(coercedFallback) ? 'richtext' : msgType,
                    content: coercedFallback,
                };
            }

            if (typeof message.content === 'string') {
                try {
                    const parsed = JSON.parse(message.content);
                    if (parsed && typeof parsed === 'object' && parsed.type && Object.prototype.hasOwnProperty.call(parsed, 'content')) {
                        return {
                            ...message,
                            type: parsed.type,
                            content: parsed.content !== undefined ? parsed.content : message.content,
                        };
                    }

                    if (parsed && typeof parsed === 'object' && this.isToolResultEnvelope(parsed)) {
                        const coercedEnvelope = this.coerceAssistantMessageContent(parsed);
                        if (coercedEnvelope && typeof coercedEnvelope === 'object' && coercedEnvelope.content !== undefined) {
                            return {
                                ...message,
                                type: coercedEnvelope.type || 'richtext',
                                content: coercedEnvelope.content,
                            };
                        }
                    }
                } catch (e) {
                    // ignore parse error for plain text fallback
                }

                const coercedContent = this.coerceAssistantMessageContent(message.content);
                if (coercedContent && typeof coercedContent === 'object' && coercedContent.content !== undefined) {
                    return {
                        ...message,
                        type: coercedContent.type || (this.isTrustedRenderedHtml(coercedContent.content) ? 'richtext' : 'text'),
                        content: coercedContent.content,
                    };
                }

                const normalizedContent = this.formatStructuredToolResult(coercedContent);
                return {
                    ...message,
                    type: this.isTrustedRenderedHtml(normalizedContent) ? 'richtext' : (message.type || 'text'),
                    content: normalizedContent || coercedContent,
                };
            }

            return message;
        },

        async normalizeConversationMessages(messages) {
            if (!Array.isArray(messages)) {
                return [];
            }

            const normalized = [];
            for (const message of messages) {
                normalized.push(await this.normalizeAssistantMessage(message));
            }

            return this.applyHumanInLoopResolvedStateToMessages(normalized);
        },

        rememberConversationId(sceneKey, conversationId) {
            if (!conversationId) {
                return;
            }

            if (!this.conversationIds) {
                this.conversationIds = {};
            }

            this.conversationIds[sceneKey] = conversationId;
            this.saveConversationIdsToStorage();
        },

        getConversationMessage(sceneKey, messageId) {
            const sceneMessages = this.conversations[sceneKey];
            if (!Array.isArray(sceneMessages)) {
                return null;
            }

            return sceneMessages.find((message) => message.id === messageId) || null;
        },

        updateStreamingAssistantMessage(sceneKey, messageId, contentOrAttributes, extraAttributes = {}) {
            const sceneMessages = this.conversations[sceneKey];
            if (!Array.isArray(sceneMessages)) {
                return;
            }

            const messageIndex = sceneMessages.findIndex((message) => message.id === messageId);
            if (messageIndex === -1) {
                return;
            }

            const updatedMessage = {
                ...sceneMessages[messageIndex]
            };

            const attributes = typeof contentOrAttributes === 'object' && contentOrAttributes !== null
                ? contentOrAttributes
                : {
                    content: contentOrAttributes,
                    ...extraAttributes
                };

            Object.entries(attributes).forEach(([key, value]) => {
                if (value === undefined) {
                    return;
                }

                if (value === null) {
                    delete updatedMessage[key];
                    return;
                }

                if (key === 'content') {
                    this.applyCoercedAssistantContent(updatedMessage, value);
                    return;
                }

                updatedMessage[key] = value;
            });

            sceneMessages[messageIndex] = updatedMessage;

            if (this.getConversationStorageKey(this.currentView) === sceneKey) {
                this.messages = sceneMessages;
            }
        },

        finishStreamingAssistantMessage(sceneKey, messageId) {
            const message = this.getConversationMessage(sceneKey, messageId);
            if (!message) {
                return;
            }

            this.updateStreamingAssistantMessage(sceneKey, messageId, {
                content: message.content || '',
                streaming: false,
            });
        },

        hasActiveStreamingMessage() {
            return this.messages.some((message) => {
                return message.role === 'assistant' && message.streaming;
            });
        },

        removeMessageFromConversation(sceneKey, message) {
            const sceneMessages = this.conversations[sceneKey];
            if (!Array.isArray(sceneMessages)) {
                return;
            }

            const messageIndex = sceneMessages.indexOf(message);
            if (messageIndex !== -1) {
                sceneMessages.splice(messageIndex, 1);
            }
        },

        decodeListQueryAttribute(encoded) {
            if (!encoded) {
                return {};
            }

            try {
                const parsed = JSON.parse(encoded);
                return parsed && typeof parsed === 'object' ? parsed : {};
            } catch (e) {
                return {};
            }
        },

        extractListHtmlFromPayload(payload) {
            if (!payload || typeof payload !== 'object') {
                return '';
            }

            const htmlFromData = payload.data?.html;
            if (typeof htmlFromData === 'string' && htmlFromData.trim() !== '') {
                return htmlFromData.trim();
            }

            const messageContent = payload.message_content;
            if (messageContent && typeof messageContent === 'object') {
                if (typeof messageContent.content === 'string' && messageContent.content.trim() !== '') {
                    return messageContent.content.trim();
                }

                if (typeof messageContent.content?.html === 'string' && messageContent.content.html.trim() !== '') {
                    return messageContent.content.html.trim();
                }
            }

            const payloadContent = payload.content;
            if (typeof payloadContent === 'string' && payloadContent.trim() !== '') {
                return payloadContent.trim();
            }

            if (payloadContent && typeof payloadContent === 'object' && typeof payloadContent.html === 'string') {
                return payloadContent.html.trim();
            }

            return '';
        },

        async fetchListPageHtml(toolName, toolArguments) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            const requestContext = this.buildCurrentRequestContext();
            const response = await fetch(resolveAiAgentRoute(config.routes, 'send'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                },
                body: JSON.stringify({
                    message: '',
                    scene: requestContext.scene,
                    conversation_id: requestContext.conversationId,
                    client_session_id: requestContext.clientSessionId,
                    confirmation_payload: {
                        confirmation_id: null,
                        tool_name: toolName,
                        arguments: toolArguments,
                    },
                }),
            });

            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload.success !== true) {
                throw new Error(payload.message || `HTTP ${response.status}`);
            }

            const html = this.extractListHtmlFromPayload(payload);
            if (html === '') {
                throw new Error(this.t('errors.generic_failed'));
            }

            return html;
        },

        resolveAssistantMessageHtmlContent(message) {
            if (!message || message.content === null || message.content === undefined) {
                return '';
            }

            if (typeof message.content === 'string') {
                return message.content;
            }

            if (typeof message.content === 'object' && message.content !== null) {
                if (typeof message.content.html === 'string') {
                    return message.content.html;
                }

                if (typeof message.content.data?.html === 'string') {
                    return message.content.data.html;
                }
            }

            return '';
        },

        commitListPageToConversation(sceneKey, listMarker, listHtml) {
            const sceneMessages = this.conversations[sceneKey];
            if (!Array.isArray(sceneMessages) || !listMarker) {
                return false;
            }

            const sanitizedHtml = this.sanitizeHtmlByType(
                this.repairRichTextInHtml(String(listHtml || '').trim()),
                'richtext'
            );
            if (sanitizedHtml === '') {
                return false;
            }

            const wrapper = document.createElement('div');
            wrapper.innerHTML = sanitizedHtml;
            const replacementList = wrapper.firstElementChild;
            if (!replacementList || !replacementList.classList.contains(listMarker)) {
                return false;
            }

            for (let i = sceneMessages.length - 1; i >= 0; i--) {
                const message = sceneMessages[i];
                if (message.role !== 'assistant') {
                    continue;
                }

                const rawContent = this.resolveAssistantMessageHtmlContent(message);
                const content = this.repairRichTextInHtml(String(rawContent || '').trim());
                if (!content.includes(listMarker)) {
                    continue;
                }

                const container = document.createElement('div');
                container.innerHTML = content;
                const existingList = container.querySelector(`.${listMarker}`);
                let nextContent = sanitizedHtml;

                if (existingList) {
                    existingList.replaceWith(replacementList.cloneNode(true));
                    nextContent = container.innerHTML;
                }

                sceneMessages[i] = {
                    ...message,
                    content: nextContent,
                    type: 'richtext',
                };

                if (this.getConversationStorageKey(this.currentView) === sceneKey) {
                    this.messages = sceneMessages.slice();
                }

                this.saveCurrentConversation();
                return true;
            }

            return false;
        },

        async handleListPaginationAction(button) {
            const listRoot = button?.closest?.('.ai-article-list, .ai-product-list');
            if (!listRoot || listRoot.getAttribute('data-list-loading') === '1') {
                return;
            }

            let toolName = String(listRoot.getAttribute('data-list-tool') || '').trim();
            if (toolName === '' && listRoot.classList.contains('ai-article-list')) {
                toolName = 'articles.list';
                listRoot.setAttribute('data-list-tool', toolName);
            }
            if (toolName === '' && listRoot.classList.contains('ai-product-list')) {
                toolName = 'product_list';
                listRoot.setAttribute('data-list-tool', toolName);
            }

            const page = Number.parseInt(String(button.getAttribute('data-page') || ''), 10);
            if (toolName === '' || !Number.isInteger(page) || page < 1) {
                return;
            }

            let query = this.decodeListQueryAttribute(listRoot.getAttribute('data-list-query'));
            if (Object.keys(query).length === 0) {
                const defaultLimit = listRoot.classList.contains('ai-product-list') ? 20 : 10;
                query = { limit: defaultLimit };
                listRoot.setAttribute('data-list-query', JSON.stringify(query));
            }

            const paginationButtons = listRoot.querySelectorAll('.ai-article-list-btn, .ai-product-list-btn');
            const listFooter = listRoot.querySelector('.ai-article-list-footer, .ai-product-list-footer');
            let activeListNode = listRoot;

            listRoot.setAttribute('data-list-loading', '1');
            if (listFooter) {
                listFooter.setAttribute('aria-busy', 'true');
            }
            paginationButtons.forEach((btn) => {
                btn.setAttribute('aria-disabled', 'true');
                if (btn.tagName === 'BUTTON') {
                    btn.setAttribute('disabled', 'disabled');
                }
            });

            try {
                const listHtml = await this.fetchListPageHtml(toolName, {
                    ...query,
                    page,
                    __confirmation_bypass: true,
                    __list_pagination: true,
                });

                const sanitizedHtml = this.sanitizeHtmlByType(
                    this.repairRichTextInHtml(String(listHtml || '').trim()),
                    'richtext'
                );
                const wrapper = document.createElement('div');
                wrapper.innerHTML = sanitizedHtml;
                const newList = wrapper.firstElementChild;
                if (!newList) {
                    throw new Error(this.t('errors.generic_failed'));
                }

                const listMarker = listRoot.classList.contains('ai-product-list')
                    ? 'ai-product-list'
                    : 'ai-article-list';
                const sceneKey = this.getConversationStorageKey(this.currentView);

                const visibleList = newList.cloneNode(true);
                listRoot.replaceWith(visibleList);
                activeListNode = visibleList;
                this.commitListPageToConversation(sceneKey, listMarker, sanitizedHtml);
                visibleList.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            } catch (error) {
                window.alert(error?.message || this.t('errors.generic_failed'));
            } finally {
                activeListNode.removeAttribute('data-list-loading');
                const activeFooter = activeListNode.querySelector('.ai-article-list-footer, .ai-product-list-footer');
                if (activeFooter) {
                    activeFooter.removeAttribute('aria-busy');
                }
                activeListNode.querySelectorAll('.ai-article-list-btn, .ai-product-list-btn').forEach((btn) => {
                    btn.removeAttribute('aria-disabled');
                    btn.removeAttribute('disabled');
                });
            }
        },
    };
}

export { createAiAgentChatModule };
