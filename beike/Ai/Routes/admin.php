<?php

use Beike\Admin\Http\Controllers\AiProviderController;
use Beike\Ai\Http\Controllers\Admin\AiConfigController;
use Beike\Ai\Http\Controllers\Admin\AiConversationController;
use Beike\Ai\Http\Controllers\Admin\AiPageController;
use Beike\Ai\Http\Controllers\Admin\AiWorkflowController;
use Beike\Ai\Http\Controllers\Admin\McpApiKeyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AI 助手管理路由
|--------------------------------------------------------------------------
|
| 这里定义了 AI 助手的管理路由，所有路由都受权限保护
|
*/

$adminName = admin_name();
Route::prefix($adminName)
    ->middleware(['admin', 'admin_auth:' . \Beike\Models\AdminUser::AUTH_GUARD])
    ->name("{$adminName}.")
    ->group(function () {

        // AI 助主页面 - 需要 Agent 访问权限
        Route::middleware('can:ai_agent_admin,web_admin')
            ->get('ai', [AiPageController::class, 'index'])
            ->name('ai.index');

        // AI 聊天路由组
        Route::prefix('ai')->group(function () {

            // 获取所有可用的 Agent 列表 - 需要 Agent 访问权限
            Route::middleware(['can:ai_agent_admin,web_admin'])
                ->get('scenes', [AiPageController::class, 'getScenes'])
                ->name('ai.scenes');

            // 获取场景配置数据（欢迎消息、页面标题等）
            Route::middleware(['can:ai_agent_admin,web_admin'])
                ->get('scene-config', [AiPageController::class, 'getSceneConfig'])
                ->name('ai.scene-config');

            Route::middleware(['can:ai_agent_admin,web_admin'])
                ->get('bootstrap', [AiPageController::class, 'bootstrap'])
                ->name('ai.bootstrap');

            // 获取工具列表
            Route::middleware(['can:ai_agent_admin,web_admin'])
                ->get('tools', [AiConfigController::class, 'getTools'])
                ->name('ai.tools');

            Route::middleware(['can:ai_agent_admin,web_admin'])
                ->get('notifications', [AiPageController::class, 'notifications'])
                ->name('ai.notifications');

            Route::middleware(['can:ai_agent_admin,web_admin'])
                ->get('widget/settings', [AiConfigController::class, 'getSettings'])
                ->name('ai.widget.settings.get');

            Route::middleware(['can:ai_agent_admin,web_admin'])
                ->post('widget/settings', [AiConfigController::class, 'saveSettings'])
                ->name('ai.widget.settings.save');

            Route::middleware(['can:ai_agent_admin,web_admin'])
                ->get('widget/providers', [AiConfigController::class, 'getProviders'])
                ->name('ai.widget.providers');

            // 获取历史记录
            Route::middleware(['can:ai_agent_admin,web_admin'])
                ->get('history', [AiConversationController::class, 'getHistory'])
                ->name('ai.history');

            Route::middleware(['can:ai_agent_admin,web_admin', 'can:ai_session_delete,web_admin'])
                ->delete('history/clear', [AiConversationController::class, 'clearHistory'])
                ->name('ai.history.clear');

            Route::middleware(['can:ai_agent_admin,web_admin'])
                ->get('conversation/{conversationId}/messages', [AiConversationController::class, 'getConversationMessages'])
                ->name('ai.conversation.messages');

            // 获取特定 Agent 的历史会话 - 需要 Agent 访问权限
            Route::middleware(['can:ai_agent_admin,web_admin'])
                ->get('sessions-by-agent', [AiConversationController::class, 'getSessionsByAgent'])
                ->name('ai.sessions.by-agent');

            // 发送消息 - 需要 Agent 访问权限和会话创建权限
            Route::middleware(['can:ai_agent_admin,web_admin', 'can:ai_session_create,web_admin'])
                ->post('chat/send', [AiConversationController::class, 'sendMessage'])
                ->name('ai.chat.send');

            // 流式消息 - 需要 Agent 访问权限和会话创建权限
            Route::middleware(['can:ai_agent_admin,web_admin', 'can:ai_session_create,web_admin'])
                ->post('chat/stream', [AiConversationController::class, 'streamMessage'])
                ->name('ai.chat.stream');

            // 会话管理路由组
            Route::prefix('sessions')->group(function () {

                // 查看所有会话 - 需要查看所有会话权限
                Route::middleware('can:ai_session_view_all,web_admin')
                    ->get('/', [AiConversationController::class, 'listSessions'])
                    ->name('ai.sessions.index');

                // 查看自己的会话 - 需要查看自己会话权限
                Route::middleware('can:ai_session_view_own,web_admin')
                    ->get('own', [AiConversationController::class, 'listOwnSessions'])
                    ->name('ai.sessions.own');

                // 删除会话 - 需要删除会话权限
                Route::middleware('can:ai_session_delete,web_admin')
                    ->delete('{id}', [AiConversationController::class, 'deleteSession'])
                    ->name('ai.sessions.delete');
            });

            // 工作流路由组
            Route::prefix('workflows')->group(function () {

                // 创建工作流 - 需要创建工作流权限
                Route::middleware('can:ai_workflow_create,web_admin')
                    ->post('/', [AiWorkflowController::class, 'createWorkflow'])
                    ->name('ai.workflows.create');

                // 执行工作流 - 需要执行工作流权限
                Route::middleware('can:ai_workflow_execute,web_admin')
                    ->post('{id}/execute', [AiWorkflowController::class, 'executeWorkflow'])
                    ->name('ai.workflows.execute');

                // 管理工作流 - 需要管理工作流权限
                Route::middleware('can:ai_workflow_manage,web_admin')
                    ->group(function () {
                        Route::get('/', [AiWorkflowController::class, 'listWorkflows'])
                            ->name('ai.workflows.index');
                        Route::get('{id}', [AiWorkflowController::class, 'getWorkflow'])
                            ->name('ai.workflows.show');
                        Route::put('{id}', [AiWorkflowController::class, 'updateWorkflow'])
                            ->name('ai.workflows.update');
                        Route::delete('{id}', [AiWorkflowController::class, 'deleteWorkflow'])
                            ->name('ai.workflows.delete');
                    });
            });

            // 配置管理路由组
            Route::prefix('config')->group(function () {
                Route::get('providers', [AiConfigController::class, 'getProviders'])
                    ->middleware('can:settings_index,web_admin')
                    ->name('ai.providers.index');

                // AI 配置管理 - 需要配置管理权限
                Route::middleware('can:ai_config_manage,web_admin')
                    ->group(function () {
                        Route::get('/', [AiConfigController::class, 'getConfig'])
                            ->name('ai.config.index');
                        Route::post('/', [AiConfigController::class, 'updateConfig'])
                            ->name('ai.config.update');
                        Route::post('providers/custom/test', [AiConfigController::class, 'testCustomProvider'])
                            ->name('ai.providers.custom.test');
                        Route::post('providers/test', [AiConfigController::class, 'testProvider'])
                            ->name('ai.providers.test');

                        // 提供商管理
                        Route::get('providers/list', [AiProviderController::class, 'index'])
                            ->name('ai.providers.list');
                        Route::post('providers', [AiProviderController::class, 'store'])
                            ->name('ai.providers.store');
                        Route::put('providers/{id}', [AiProviderController::class, 'update'])
                            ->name('ai.providers.update');
                        Route::delete('providers/{id}', [AiProviderController::class, 'destroy'])
                            ->name('ai.providers.destroy');
                        Route::post('providers/{id}/toggle', [AiProviderController::class, 'toggleEnabled'])
                            ->name('ai.providers.toggle');
                        Route::put('providers/{id}/models', [AiProviderController::class, 'updateModels'])
                            ->name('ai.providers.models');
                        Route::get('providers/{id}/models', [AiProviderController::class, 'listModels'])
                            ->name('ai.providers.models.list');
                        Route::post('providers/{id}/models/item', [AiProviderController::class, 'addModel'])
                            ->name('ai.providers.models.add');
                        Route::delete('providers/{id}/models/{modelId}', [AiProviderController::class, 'deleteModel'])
                            ->name('ai.providers.models.delete');
                        Route::post('providers/{id}/test', [AiProviderController::class, 'testConnection'])
                            ->name('ai.providers.test');
                    });

                // 提示词管理 - 需要提示词管理权限
                Route::middleware('can:ai_prompt_manage,web_admin')
                    ->prefix('prompts')
                    ->group(function () {
                        Route::get('/', [AiConfigController::class, 'listPrompts'])
                            ->name('ai.prompts.index');
                        Route::post('/', [AiConfigController::class, 'createPrompt'])
                            ->name('ai.prompts.create');
                        Route::get('{id}', [AiConfigController::class, 'getPrompt'])
                            ->name('ai.prompts.show');
                        Route::put('{id}', [AiConfigController::class, 'updatePrompt'])
                            ->name('ai.prompts.update');
                        Route::delete('{id}', [AiConfigController::class, 'deletePrompt'])
                            ->name('ai.prompts.delete');
                    });

                // MCP API Key 管理 - 需要配置管理权限
                Route::middleware('can:ai_config_manage,web_admin')
                    ->prefix('mcp-keys')
                    ->group(function () {
                        Route::get('/', [McpApiKeyController::class, 'index'])
                            ->name('ai.mcp-keys.index');
                        Route::get('create', [McpApiKeyController::class, 'create'])
                            ->name('ai.mcp-keys.create');
                        Route::get('list', [McpApiKeyController::class, 'list'])
                            ->name('ai.mcp-keys.list');
                        Route::get('tools', [McpApiKeyController::class, 'getAvailableTools'])
                            ->name('ai.mcp-keys.tools');
                        Route::get('{id}/edit', [McpApiKeyController::class, 'edit'])
                            ->name('ai.mcp-keys.edit');
                        Route::post('/', [McpApiKeyController::class, 'store'])
                            ->name('ai.mcp-keys.store');
                        Route::put('{id}', [McpApiKeyController::class, 'update'])
                            ->name('ai.mcp-keys.update');
                        Route::delete('{id}', [McpApiKeyController::class, 'destroy'])
                            ->name('ai.mcp-keys.destroy');
                        Route::post('{id}/deactivate', [McpApiKeyController::class, 'deactivate'])
                            ->name('ai.mcp-keys.deactivate');
                    });
            });
        });
    });
