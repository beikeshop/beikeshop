<?php

namespace Beike\Ai\Http\Controllers\Admin;

use Beike\Ai\Models\AiMcpApiKey;
use Beike\Ai\Services\Mcp\McpApiKeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class McpApiKeyController extends AbstractAiAdminController
{
    public function __construct(
        private McpApiKeyService $apiKeyService
    ) {}

    public function index(Request $request): mixed
    {
        $keys = AiMcpApiKey::query()
            ->orderByDesc('created_at')
            ->get();

        return view('admin::pages.mcp_api_keys.index', compact('keys'));
    }

    /**
     * Show the create form page.
     */
    public function create(): mixed
    {
        return $this->renderForm(null, __('admin/common.text_create'));
    }

    /**
     * Show the edit form page.
     */
    public function edit(string $id): mixed
    {
        $apiKey = AiMcpApiKey::query()->find((int) $id);

        if (! $apiKey) {
            abort(404, "API Key #{$id} not found");
        }

        return $this->renderForm($apiKey, __('common.edit'));
    }

    /**
     * Render the shared create/edit form page.
     */
    protected function renderForm(?AiMcpApiKey $apiKey, string $pageTitle): mixed
    {
        if (! $apiKey) {
            return view('admin::pages.mcp_api_keys.form', [
                'apiKeyData' => null,
                'pageTitle'  => $pageTitle,
            ]);
        }

        // Build data array manually from raw attributes because Blade templates
        // need scalar values and the model's array cast produces objects that
        // don't serialize cleanly for form inputs.
        $rawAttributes   = $apiKey->getAttributes();
        $allowedToolsRaw = $rawAttributes['allowed_tools'] ?? null;
        $allowedTools    = null;
        if ($allowedToolsRaw !== null) {
            $allowedTools = is_string($allowedToolsRaw)
                ? json_decode($allowedToolsRaw, true) ?? []
                : $allowedToolsRaw;
            if (! is_array($allowedTools)) {
                $allowedTools = [];
            }
        }

        $expiresAt = '';
        if (! empty($rawAttributes['expires_at'])) {
            $expiresAt = is_string($rawAttributes['expires_at'])
                ? date('Y-m-d', strtotime($rawAttributes['expires_at']))
                : $rawAttributes['expires_at'];
        }

        $apiKeyData = [
            'id'            => (int) $rawAttributes['id'],
            'name'          => (string) ($rawAttributes['name'] ?? ''),
            'rate_limit'    => (int) ($rawAttributes['rate_limit'] ?? 100),
            'expires_at'    => $expiresAt,
            'allowed_tools' => $allowedTools,
        ];

        return view('admin::pages.mcp_api_keys.form', [
            'apiKeyData' => $apiKeyData,
            'pageTitle'  => $pageTitle,
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        $keys = AiMcpApiKey::query()
            ->when(trim((string) $request->input('name', '')) !== '', function ($query) use ($request) {
                $query->where('name', 'like', '%' . trim((string) $request->input('name')) . '%');
            })
            ->when($request->input('is_active') !== null, function ($query) use ($request) {
                $query->where('is_active', (bool) $request->input('is_active'));
            })
            ->orderByDesc('created_at')
            ->get();

        return response()->json($keys->map(function ($key) {
            $data        = $key->toArray();
            $data['key'] = $key->maskedKey();

            return $data;
        }));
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

        // Convert empty string to null so nullable expires_at works correctly
        if (isset($data['expires_at']) && trim($data['expires_at']) === '') {
            $data['expires_at'] = null;
        }

        $apiKey = $this->apiKeyService->create($data);

        return response()->json([
            'success' => true,
            'message' => 'API Key 创建成功',
            'data'    => [
                'id'      => $apiKey->id,
                'api_key' => $apiKey->key,
                'name'    => $apiKey->name,
            ],
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $apiKey = AiMcpApiKey::find($id);

        if (! $apiKey) {
            return $this->jsonError('NOT_FOUND', 'API Key 不存在', 404);
        }

        $data        = $apiKey->toArray();
        $data['key'] = $apiKey->maskedKey();

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $apiKey = AiMcpApiKey::find($id);

        if (! $apiKey) {
            return $this->jsonError('NOT_FOUND', 'API Key 不存在', 404);
        }

        $data = $request->validate([
            'name'           => 'sometimes|string|max:100',
            'allowed_tools'  => 'sometimes|nullable|array',
            'rate_limit'     => 'sometimes|integer|min:1|max:10000',
            'expires_at'     => 'sometimes|nullable|date',
            'is_active'      => 'sometimes|boolean',
        ]);

        // Convert empty string to null
        if (isset($data['expires_at']) && trim($data['expires_at']) === '') {
            $data['expires_at'] = null;
        }

        $apiKey->update($data);

        Cache::forget('mcp_key:' . hash('sha256', $apiKey->key));

        return response()->json([
            'success' => true,
            'message' => 'API Key 更新成功',
            'data'    => $apiKey->fresh(),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $apiKey = AiMcpApiKey::find($id);

        if (! $apiKey) {
            return $this->jsonError('NOT_FOUND', 'API Key 不存在', 404);
        }

        $this->apiKeyService->delete($apiKey);

        return response()->json([
            'success' => true,
            'message' => 'API Key 已删除',
        ]);
    }

    public function deactivate(string $id): JsonResponse
    {
        $apiKey = AiMcpApiKey::find($id);

        if (! $apiKey) {
            return $this->jsonError('NOT_FOUND', 'API Key 不存在', 404);
        }

        $this->apiKeyService->deactivate($apiKey);

        return response()->json([
            'success' => true,
            'message' => 'API Key 已禁用',
            'data'    => $apiKey->fresh(),
        ]);
    }

    public function getAvailableTools(): JsonResponse
    {
        $extensionService = app(\Beike\Ai\Services\AiExtensionService::class);
        $tools            = $extensionService->getRegisteredTools();

        // 分类中文名映射
        $categoryNames = [
            'product'            => '商品管理',
            'product-catalog'    => '商品管理',
            'order'              => '订单分析',
            'order-analysis'     => '订单分析',
            'customer'           => '客户洞察',
            'customer-insight'   => '客户洞察',
            'article'            => '文章管理',
            'articles'           => '文章管理',
        ];

        // 工具中文名映射
        $toolNames = [
            // 商品管理
            'product_list'         => '商品列表',
            'product_detail'       => '商品详情',
            'product_create'       => '创建商品',
            'product_update'       => '更新商品',
            'product_image_upload' => '上传商品图片',
            'product_delete'       => '删除商品',
            'product_analytics'    => '商品分析',
            'product_optimization' => '商品优化',
            // 订单分析
            'order_query'         => '查询订单',
            'order_analytics'     => '订单统计',
            'order_trend'         => '销售趋势',
            'order_status_update' => '订单状态更新',
            // 客户洞察
            'customer_query'     => '查询客户',
            'customer_create'    => '创建客户',
            'customer_update'    => '更新客户',
            'customer_delete'    => '删除客户',
            'customer_analytics' => '客户分析',
            'customer_behavior'  => '客户行为',
            'customer_wishlist'  => '收藏清单',
            'customer_rma'       => '售后管理',
            'refund_process'     => '退款处理',
        ];

        // 按 agent/category 分组
        $grouped = [];
        foreach ($tools as $tool) {
            $agent        = $tool['agent'] ?? 'default';
            $toolId       = $tool['id']    ?? $tool['name'];
            $categoryId   = $toolId === 'product_image_upload' ? 'product-catalog' : $agent;
            $categoryName = $categoryNames[$categoryId] ?? $categoryNames[$toolId] ?? $categoryId;

            if (! isset($grouped[$categoryId])) {
                $grouped[$categoryId] = [
                    'id'    => $categoryId,
                    'name'  => $categoryName,
                    'tools' => [],
                ];
            }
            $grouped[$categoryId]['tools'][] = [
                'id'          => $toolId,
                'name'        => $toolNames[$toolId]  ?? $tool['name'],
                'description' => $tool['description'] ?? '',
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => array_values($grouped),
        ]);
    }
}
