<?php

namespace Beike\Ai\Http\Controllers\Admin;

use Beike\Admin\Http\Requests\SaveAiSettingsRequest;
use Beike\Ai\Models\AiPrompt;
use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\AiProviderConfigService;
use Beike\Ai\Services\AiUserSettingService;
use Beike\Ai\Services\OllamaModelResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiConfigController extends AbstractAiAdminController
{
    public function __construct(
        private OllamaModelResolver $ollamaModelResolver,
        private AiProviderConfigService $providerConfigService,
        private AiUserSettingService $userSettingService,
        private AiExtensionService $extensionService,
    ) {}

    public function getConfig(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'ai_agent_icon'    => system_setting('base.ai_agent_icon', ''),
                'ai_custom_name'   => system_setting('base.ai_custom_name', ''),
                'ai_api_endpoint'  => system_setting('base.ai_api_endpoint', ''),
                'ai_custom_models' => system_setting('base.ai_custom_models', ''),
                'has_ai_api_key'   => ! empty(system_setting('base.ai_api_key', '')),
                'chat'             => [
                    'enabled'     => (bool) config('ai.chat.enabled', true),
                    'max_history' => (int) config('ai.chat.max_history', 50),
                    'timeout'     => (int) config('ai.chat.timeout', 60),
                ],
            ],
        ]);
    }

    public function updateConfig(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ai_agent_icon'    => 'sometimes|string|max:1000',
            'ai_custom_name'   => 'sometimes|string|max:255',
            'ai_api_endpoint'  => 'sometimes|string|max:500',
            'ai_custom_models' => 'sometimes',
            'ai_api_key'       => 'sometimes|string|max:500',
        ]);

        if (array_key_exists('ai_custom_models', $data) && is_array($data['ai_custom_models'])) {
            $data['ai_custom_models'] = implode(',', array_values(array_filter(array_map(
                fn ($item) => trim((string) $item),
                $data['ai_custom_models']
            ))));
        }

        foreach ($data as $key => $value) {
            SettingRepo::storeValue($key, $value, 'base', 'system');
        }

        return response()->json([
            'success' => true,
            'message' => '配置已更新',
            'data'    => [
                'updated_keys' => array_keys($data),
            ],
        ]);
    }

    public function listPrompts(Request $request): JsonResponse
    {
        $prompts = AiPrompt::query()
            ->when(trim((string) $request->input('name', '')) !== '', function ($query) use ($request) {
                $query->where('name', 'like', '%' . trim((string) $request->input('name')) . '%');
            })
            ->orderByDesc('updated_at')
            ->paginate(
                min(max((int) $request->input('per_page', 20), 1), 100),
                ['*'],
                'page',
                max((int) $request->input('page', 1), 1)
            );

        return response()->json([
            'success'   => true,
            'data'      => $prompts->items(),
            'total'     => $prompts->total(),
            'page'      => $prompts->currentPage(),
            'per_page'  => $prompts->perPage(),
            'last_page' => $prompts->lastPage(),
        ]);
    }

    public function createPrompt(Request $request): JsonResponse
    {
        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $data = $request->validate([
            'name'      => 'required|string|max:255',
            'version'   => 'nullable|string|max:50',
            'content'   => 'required|string',
            'variables' => 'nullable|array',
            'metadata'  => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ]);

        $isActive = (bool) ($data['is_active'] ?? true);
        if ($isActive) {
            AiPrompt::query()->where('name', $data['name'])->update(['is_active' => false]);
        }

        $prompt = AiPrompt::query()->create([
            'name'       => $data['name'],
            'version'    => $data['version'] ?? 'v1',
            'content'    => $data['content'],
            'variables'  => $data['variables'] ?? [],
            'metadata'   => $data['metadata']  ?? [],
            'is_active'  => $isActive,
            'created_by' => $user->id ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => '提示词创建成功',
            'data'    => $prompt,
        ]);
    }

    public function getPrompt(string $id): JsonResponse
    {
        $prompt = AiPrompt::query()->find($id);
        if (! $prompt) {
            return $this->jsonError('NOT_FOUND', '提示词不存在', 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $prompt,
        ]);
    }

    public function updatePrompt(Request $request, string $id): JsonResponse
    {
        $prompt = AiPrompt::query()->find($id);
        if (! $prompt) {
            return $this->jsonError('NOT_FOUND', '提示词不存在', 404);
        }

        $data = $request->validate([
            'name'      => 'sometimes|string|max:255',
            'version'   => 'sometimes|string|max:50',
            'content'   => 'sometimes|string',
            'variables' => 'sometimes|array',
            'metadata'  => 'sometimes|array',
            'is_active' => 'sometimes|boolean',
        ]);

        if (($data['is_active'] ?? false) === true) {
            AiPrompt::query()
                ->where('name', $data['name'] ?? $prompt->name)
                ->where('id', '!=', $prompt->id)
                ->update(['is_active' => false]);
        }

        $prompt->update($data);

        return response()->json([
            'success' => true,
            'message' => '提示词更新成功',
            'data'    => $prompt->fresh(),
        ]);
    }

    public function deletePrompt(string $id): JsonResponse
    {
        $prompt = AiPrompt::query()->find($id);
        if (! $prompt) {
            return $this->jsonError('NOT_FOUND', '提示词不存在', 404);
        }

        $prompt->delete();

        return response()->json([
            'success' => true,
            'message' => '提示词已删除',
        ]);
    }

    public function getSettings(Request $request): JsonResponse
    {
        $this->logLegacyRouteUsage($request);

        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $settings = $this->userSettingService->getUserSettings($user->id, 'admin');

        $defaults = [
            'responseLength' => 'balanced',
        ];

        $resolvedSettings = collect($defaults)->mapWithKeys(fn ($default, $key) => [
            $key => $settings[$key] ?? $default,
        ])->toArray();

        return response()->json([
            'success' => true,
            'data'    => $resolvedSettings,
        ]);
    }

    public function getProviders(): JsonResponse
    {
        $this->logLegacyRouteUsage(request());

        $providers = $this->providerConfigService->getProviders();
        $result    = [];

        foreach ($providers as $key => $providerConfig) {
            // 只有启用的提供商才返回
            if (! ($providerConfig['enabled'] ?? true)) {
                continue;
            }

            $models = $providerConfig['models'] ?? [];

            // Ollama 需要动态过滤已安装的模型
            if ($key === 'ollama') {
                $models = $this->ollamaModelResolver->filterProviderModels($models);
            }

            $result[$key] = [
                'name'   => $providerConfig['name']   ?? $key,
                'driver' => $providerConfig['driver'] ?? 'openai',
                'protocol' => $providerConfig['protocol'] ?? 'openai_chat_completions',
                'capabilities' => $providerConfig['capabilities'] ?? [
                    'stream' => true,
                    'tools' => true,
                    'json_schema' => false,
                ],
                'models' => $models,
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => $result,
        ]);
    }

    public function testCustomProvider(Request $request): JsonResponse
    {
        $data = $request->validate([
            'api_key' => 'required|string|max:500',
            'api_endpoint' => 'required|string|max:500',
            'model' => 'required|string|max:255',
        ]);

        $endpoint = rtrim((string) $data['api_endpoint'], '/') . '/chat/completions';
        try {
            $response = Http::withToken($data['api_key'])->timeout(15)->post($endpoint, [
                'model' => $data['model'],
                'messages' => [['role' => 'user', 'content' => 'ping']],
                'max_tokens' => 1,
                'stream' => false,
            ]);
            if (! $response->successful()) {
                return response()->json(['success' => false, 'message' => '接口返回 HTTP ' . $response->status()], 422);
            }
            return response()->json(['success' => true, 'message' => '连接成功']);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => '连接失败：' . $e->getMessage()], 422);
        }
    }

    public function testProvider(Request $request): JsonResponse
    {
        $data = $request->validate([
            'provider' => 'required|string|max:50',
            'model' => 'required|string|max:255',
            'api_key' => 'nullable|string|max:500',
            'api_endpoint' => 'nullable|string|max:500',
        ]);

        $config = $this->providerConfigService->getApiConfig($data['provider']);
        if (! empty($data['api_key'])) {
            $config['key'] = $data['api_key'];
        }
        if ($data['provider'] === 'custom' && ! empty($data['api_endpoint'])) {
            $config['url'] = $data['api_endpoint'];
        }
        $endpoint = rtrim((string) ($config['url'] ?? ''), '/') . '/chat/completions';

        if ($endpoint === '/chat/completions' || empty($config['key'])) {
            return response()->json(['success' => false, 'message' => '请先填写 API Key 和 API Base URL'], 422);
        }

        try {
            $response = Http::withToken((string) $config['key'])->timeout(15)->post($endpoint, [
                'model' => $data['model'],
                'messages' => [['role' => 'user', 'content' => 'ping']],
                'max_tokens' => 1,
                'stream' => false,
            ]);

            if (! $response->successful()) {
                return response()->json(['success' => false, 'message' => '接口返回 HTTP ' . $response->status()], 422);
            }

            return response()->json(['success' => true, 'message' => '连通性测试成功']);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => '连通性测试失败：' . $e->getMessage()], 422);
        }
    }

    public function getTools(): JsonResponse
    {
        $tools = $this->extensionService->getRegisteredTools();

        // 动态获取场景标题（来自 AiUiConfig 和插件场景定义）
        $scenes = \Beike\Ai\Support\AiUiConfig::resolveSceneDefinitions();

        // Agent key 到 UI scene key 的映射（与 getAgentSceneForUiScene 反向）
        $agentToScene = [
            'order-analysis'   => 'orders',
            'customer-insight' => 'customers',
            'product-catalog'  => 'products',
            'articles'         => 'articles',
            'admin'            => 'dashboard',
        ];

        // 按 agent 分组，自动从场景定义获取中文名称
        $grouped = [];
        foreach ($tools as $tool) {
            $agent                 = $tool['agent']              ?? 'default';
            $sceneKey              = $agentToScene[$agent]       ?? $agent;
            $groupName             = $scenes[$sceneKey]['title'] ?? ucfirst($agent);
            $grouped[$groupName][] = $tool;
        }

        return response()->json([
            'success' => true,
            'data'    => $grouped,
        ]);
    }

    public function saveSettings(SaveAiSettingsRequest $request): JsonResponse
    {
        $this->logLegacyRouteUsage($request);

        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $validated = $request->validated();

        $this->userSettingService->setUserSettings($user->id, 'admin', $validated);

        return response()->json([
            'success' => true,
            'message' => '设置已保存',
        ]);
    }
}
