<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Ai\Models\AiMcpApiKey;
use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\Mcp\McpApiKeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class McpApiKeyController
{
    public function __construct(
        protected McpApiKeyService $apiKeyService
    ) {}

    public function index(Request $request)
    {
        $keys = AiMcpApiKey::query()
            ->when(trim((string) $request->input('name', '')) !== '', function ($query) use ($request) {
                $query->where('name', 'like', '%' . trim((string) $request->input('name')) . '%');
            })
            ->when($request->input('is_active') !== null, function ($query) use ($request) {
                $query->where('is_active', (bool) $request->input('is_active'));
            })
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (AiMcpApiKey $key) => $this->serializeKey($key));

        return hook_filter('admin_api.mcp_api_key.index.data', [
            'mcp_api_keys' => $keys,
        ]);
    }

    public function show(AiMcpApiKey $mcpApiKey)
    {
        return hook_filter('admin_api.mcp_api_key.show.data', $this->serializeKey($mcpApiKey));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'            => 'required|string|max:100',
            'allowed_tools'   => 'nullable|array',
            'rate_limit'      => 'nullable|integer|min:1|max:10000',
            'expires_at'      => 'nullable|date',
            'generate_secret' => 'nullable|boolean',
        ]);

        if (isset($data['expires_at']) && trim((string) $data['expires_at']) === '') {
            $data['expires_at'] = null;
        }

        $apiKey = $this->apiKeyService->create($data);

        return json_success('API Key 创建成功', [
            'id'      => $apiKey->id,
            'api_key' => $apiKey->key,
            'name'    => $apiKey->name,
        ]);
    }

    public function update(Request $request, AiMcpApiKey $mcpApiKey): JsonResponse
    {
        $data = $request->validate([
            'name'          => 'sometimes|string|max:100',
            'allowed_tools' => 'sometimes|nullable|array',
            'rate_limit'    => 'sometimes|integer|min:1|max:10000',
            'expires_at'    => 'sometimes|nullable|date',
            'is_active'     => 'sometimes|boolean',
        ]);

        if (isset($data['expires_at']) && trim((string) $data['expires_at']) === '') {
            $data['expires_at'] = null;
        }

        $mcpApiKey->update($data);
        Cache::forget('mcp_key:' . hash('sha256', $mcpApiKey->key));

        return json_success('API Key 更新成功', $this->serializeKey($mcpApiKey->fresh()));
    }

    public function destroy(AiMcpApiKey $mcpApiKey): JsonResponse
    {
        $this->apiKeyService->delete($mcpApiKey);

        return json_success('API Key 已删除');
    }

    public function deactivate(AiMcpApiKey $mcpApiKey): JsonResponse
    {
        $this->apiKeyService->deactivate($mcpApiKey);

        return json_success('API Key 已禁用', $this->serializeKey($mcpApiKey->fresh()));
    }

    public function tools(AiExtensionService $extensionService): JsonResponse
    {
        return json_success('success', [
            'tools' => $extensionService->getRegisteredTools(),
        ]);
    }

    protected function serializeKey(AiMcpApiKey $key): array
    {
        $data        = $key->toArray();
        $data['key'] = $key->maskedKey();

        return $data;
    }
}
