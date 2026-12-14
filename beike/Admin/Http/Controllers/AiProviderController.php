<?php

namespace Beike\Admin\Http\Controllers;

use Beike\Ai\Services\AiProviderConfigService;
use Beike\Models\AiProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiProviderController extends Controller
{
    public function __construct(
        private AiProviderConfigService $providerConfigService,
    ) {}

    /**
     * 提供商列表
     */
    public function index(): JsonResponse
    {
        $providers = AiProvider::orderBy('sort_order')->orderBy('id')->get();

        return response()->json([
            'success' => true,
            'data'    => $providers->map(function ($provider) {
                return [
                    'id'          => $provider->id,
                    'key'         => $provider->key,
                    'name'        => $provider->name,
                    'driver'      => $provider->driver,
                    'protocol'    => $provider->protocol ?: 'openai_chat_completions',
                    'api_url'     => $provider->api_url,
                    'has_api_key' => ! empty($provider->api_key),
                    'enabled'     => $provider->enabled,
                    'sort_order'  => $provider->sort_order,
                    'models'      => $provider->getModels(),
                    'extra'       => $provider->extra,
                ];
            }),
        ]);
    }

    /**
     * 创建提供商
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key'        => 'required|string|max:50|unique:ai_providers,key',
            'name'       => 'required|string|max:100',
            'driver'     => 'required|string|max:50',
            'protocol'   => 'nullable|in:openai_chat_completions',
            'api_key'    => 'nullable|string|max:500',
            'api_url'    => 'nullable|string|max:500',
            'enabled'    => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
            'models'     => 'nullable|array',
            'models.*'   => 'string',
            'extra'      => 'nullable|array',
        ]);

        $provider = AiProvider::create([
            'key'        => $data['key'],
            'name'       => $data['name'],
            'driver'     => $data['driver'],
            'protocol'   => $data['protocol'] ?? 'openai_chat_completions',
            'api_key'    => $data['api_key']    ?? null,
            'api_url'    => $data['api_url']    ?? null,
            'enabled'    => $data['enabled']    ?? true,
            'sort_order' => $data['sort_order'] ?? 0,
            'models'     => $data['models']     ?? [],
            'extra'      => $data['extra']      ?? [],
        ]);

        $this->providerConfigService->flushCache();

        return response()->json([
            'success' => true,
            'message' => '提供商创建成功',
            'data'    => [
                'id' => $provider->id,
            ],
        ]);
    }

    /**
     * 更新提供商
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $provider = AiProvider::find($id);
        if ($provider === null) {
            return response()->json([
                'success' => false,
                'message' => '提供商不存在',
            ], 404);
        }

        $data = $request->validate([
            'name'       => 'sometimes|string|max:100',
            'driver'     => 'sometimes|string|max:50',
            'protocol'   => 'sometimes|in:openai_chat_completions',
            'api_key'    => 'nullable|string|max:500',
            'api_url'    => 'nullable|string|max:500',
            'enabled'    => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer',
            'models'     => 'sometimes|array',
            'models.*'   => 'string',
            'extra'      => 'sometimes|array',
        ]);

        // 如果 api_key 为空，保持原值
        if (! array_key_exists('api_key', $data)) {
            $data['api_key'] = $provider->api_key;
        }

        $provider->update($data);

        $this->providerConfigService->flushCache();

        return response()->json([
            'success' => true,
            'message' => '提供商更新成功',
        ]);
    }

    /**
     * 删除提供商
     */
    public function destroy(int $id): JsonResponse
    {
        $provider = AiProvider::find($id);
        if ($provider === null) {
            return response()->json([
                'success' => false,
                'message' => '提供商不存在',
            ], 404);
        }

        // 预设提供商不允许删除，只允许禁用
        $presetKeys = ['qwen', 'zhipu', 'kimi', 'openai'];
        if (in_array($provider->key, $presetKeys, true)) {
            return response()->json([
                'success' => false,
                'message' => '预设提供商不可删除，请先禁用',
            ], 403);
        }

        $provider->delete();

        $this->providerConfigService->flushCache();

        return response()->json([
            'success' => true,
            'message' => '提供商删除成功',
        ]);
    }

    /**
     * 切换启用状态
     */
    public function toggleEnabled(int $id): JsonResponse
    {
        $provider = AiProvider::find($id);
        if ($provider === null) {
            return response()->json([
                'success' => false,
                'message' => '提供商不存在',
            ], 404);
        }

        $provider->update(['enabled' => ! $provider->enabled]);

        $this->providerConfigService->flushCache();

        return response()->json([
            'success' => true,
            'message' => $provider->enabled ? '已启用' : '已禁用',
            'data'    => ['enabled' => $provider->enabled],
        ]);
    }

    /**
     * 更新模型列表
     */
    public function updateModels(Request $request, int $id): JsonResponse
    {
        $provider = AiProvider::find($id);
        if ($provider === null) {
            return response()->json([
                'success' => false,
                'message' => '提供商不存在',
            ], 404);
        }

        $data = $request->validate([
            'models'     => 'required|array',
            'models.*'   => 'string',
        ]);

        $provider->update(['models' => $data['models']]);

        $this->providerConfigService->flushCache();

        return response()->json([
            'success' => true,
            'message' => '模型列表更新成功',
        ]);
    }

    public function listModels(int $id): JsonResponse
    {
        $provider = AiProvider::find($id);
        if (! $provider) return response()->json(['success' => false, 'message' => '提供商不存在'], 404);
        return response()->json(['success' => true, 'data' => $provider->getModels()]);
    }

    public function addModel(Request $request, int $id): JsonResponse
    {
        $provider = AiProvider::find($id);
        if (! $provider) return response()->json(['success' => false, 'message' => '提供商不存在'], 404);
        $data = $request->validate(['model_id' => 'required|string|max:255', 'name' => 'nullable|string|max:255']);
        $models = $provider->getModels();
        $models[$data['model_id']] = $data['name'] ?? $data['model_id'];
        $provider->update(['models' => $models]);
        $this->providerConfigService->flushCache();
        return response()->json(['success' => true, 'data' => $models]);
    }

    public function deleteModel(int $id, string $modelId): JsonResponse
    {
        $provider = AiProvider::find($id);
        if (! $provider) return response()->json(['success' => false, 'message' => '提供商不存在'], 404);
        $models = $provider->getModels();
        unset($models[$modelId]);
        $provider->update(['models' => $models]);
        $this->providerConfigService->flushCache();
        return response()->json(['success' => true, 'data' => $models]);
    }

    public function testConnection(Request $request, int $id): JsonResponse
    {
        $provider = AiProvider::find($id);
        if (! $provider) {
            return response()->json(['success' => false, 'message' => '提供商不存在'], 404);
        }

        $data = $request->validate(['model' => 'required|string|max:255']);
        $baseUrl = rtrim((string) $provider->api_url, '/');
        if ($baseUrl === '' || ($provider->protocol ?: 'openai_chat_completions') !== 'openai_chat_completions') {
            return response()->json(['success' => false, 'message' => '仅支持 OpenAI Chat Completions API'], 422);
        }

        try {
            $response = Http::withToken((string) $provider->api_key)->timeout(15)->post($baseUrl . '/chat/completions', [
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
}
