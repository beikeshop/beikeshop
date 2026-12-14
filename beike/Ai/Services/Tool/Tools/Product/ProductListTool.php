<?php

namespace Beike\Ai\Services\Tool\Tools\Product;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Ai\Support\ProductCardPresenter;
use Beike\Repositories\ProductRepo;
use Laravel\Ai\Tools\Request;

class ProductListTool extends BaseTool
{
    /**
     * 工具描述
     */
    public function description(): string
    {
        return '查询商品列表，支持分页、筛选、排序';
    }

    /**
     * 参数 Schema
     */
    public function schema($schema): array
    {
        return array_merge(
            $this->paginationSchema($schema),
            [
                'status' => $schema
                    ->string()
                    ->description('商品状态：active, inactive')
                    ->enum(['active', 'inactive']),
                'keyword' => $schema
                    ->string()
                    ->description('搜索关键词'),
            ],
            $this->sortSchema($schema, ['created_at', 'updated_at', 'price', 'sales'])
        );
    }

    /**
     * 处理逻辑
     */
    protected function doHandle(array $input): mixed
    {
        $request    = new Request($input);
        $pagination = $this->normalizePagination(
            $request->integer('page', 1),
            $request->integer('limit', 20)
        );

        $filters = [
            'page'     => $pagination['page'],
            'per_page' => $pagination['limit'],
            'keyword'  => trim((string) $request->string('keyword')),
            'sort'     => $this->normalizeSortField((string) $request->string('sort', 'created_at')),
            'order'    => (string) $request->string('order', 'desc'),
        ];

        $status = trim((string) $request->string('status'));
        if (in_array($status, ['active', 'inactive'], true)) {
            $filters['active'] = $status === 'active' ? 1 : 0;
        }

        $result   = ProductRepo::list($filters);
        $items    = $this->formatProductItems($result->items());
        $page     = $result->currentPage();
        $lastPage = $result->lastPage();
        $total    = $result->total();

        $listQuery = $this->buildListQueryForPagination($filters, $pagination, $status);

        $payload = [
            'items'     => $items,
            'total'     => $total,
            'page'      => $page,
            'last_page' => $lastPage,
            'per_page'  => $pagination['limit'],
            'html'      => view('ai::admin.ai-chat.components.product-list', [
                'products'  => $items,
                'total'     => $total,
                'page'      => $page,
                'perPage'   => $pagination['limit'],
                'lastPage'  => $lastPage,
                'listQuery' => $listQuery,
            ])->render(),
        ];

        $message = $total > 0
            ? sprintf('共找到 %d 件商品（第 %d/%d 页）', $total, $page, max(1, $lastPage))
            : '未找到符合条件的商品';

        return $this->toolResponse(
            true,
            $payload,
            $message,
            ToolResponseCode::SUCCESS,
            TypeInferenceRules::TYPE_CARD,
            ['render_binding' => 'product-list']
        );
    }

    /**
     * 供前端分页按钮重复调用 product_list 时还原筛选条件（不含 page）。
     *
     * @return array<string, mixed>
     */
    protected function buildListQueryForPagination(array $filters, array $pagination, string $status): array
    {
        $sort = (string) ($filters['sort'] ?? 'created_at');
        $sort = match ($sort) {
            'product_skus.price' => 'price',
            'products.sales', 'sales_count' => 'sales',
            default => str_starts_with($sort, 'products.') ? substr($sort, 9) : $sort,
        };

        $query = [
            'limit' => $pagination['limit'],
            'sort'  => $sort,
            'order' => (string) ($filters['order'] ?? 'desc'),
        ];

        if (($filters['keyword'] ?? '') !== '') {
            $query['keyword'] = $filters['keyword'];
        }

        if (in_array($status, ['active', 'inactive'], true)) {
            $query['status'] = $status;
        }

        return $query;
    }

    /**
     * 与 ProductRepo::getBuilder 排序字段对齐。
     */
    protected function normalizeSortField(string $sort): string
    {
        $sort = trim($sort);

        return match ($sort) {
            'price' => 'product_skus.price',
            'sales' => 'sales',
            default => $sort,
        };
    }

    /**
     * 格式化商品数据，处理图片URL等字段
     */
    protected function formatProductItems(array $items): array
    {
        if (empty($items)) {
            return [];
        }

        $formatted = array_map(function ($item) {
            $row = ProductCardPresenter::formatListItem($item);
            if ($row === []) {
                return $row;
            }

            $row['stock']  = $row['quantity'] ?? 0;
            $row['status'] = ($row['active'] ?? false) ? '在售' : '下架';
            if (is_array($row['brand'] ?? null)) {
                $row['brand'] = $row['brand']['name'] ?? '';
            }

            return $this->redactRow($row);
        }, $items);

        return array_values(array_filter($formatted, static fn (array $row): bool => $row !== []));
    }
}
