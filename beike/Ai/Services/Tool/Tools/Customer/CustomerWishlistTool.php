<?php

namespace Beike\Ai\Services\Tool\Tools\Customer;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Customer;
use Beike\Models\CustomerWishlist;
use Beike\Models\Product;

/**
 * 客户收藏管理工具
 *
 * 查询客户收藏的商品列表，支持添加/移除收藏。
 */
class CustomerWishlistTool extends BaseTool
{
    public function description(): string
    {
        return '管理客户收藏商品，支持查询收藏列表、添加或移除收藏';
    }

    public function schema($schema): array
    {
        return [
            'customer_id' => $schema
                ->integer()
                ->description('客户 ID')
                ->required(),
            'action' => $schema
                ->string()
                ->description('操作类型：list（查询列表）、add（添加收藏）、remove（移除收藏）')
                ->enum(['list', 'add', 'remove'])
                ->default('list'),
            'product_id' => $schema
                ->integer()
                ->description('商品 ID（用于 add 或 remove 操作）'),
            'page' => $schema
                ->integer()
                ->description('页码（用于 list 操作）')
                ->default(1),
            'limit' => $schema
                ->integer()
                ->description('每页数量（用于 list 操作）')
                ->default(20),
        ];
    }

    protected function doHandle(array $input): mixed
    {
        $customerId = (int) ($input['customer_id'] ?? 0);
        $action     = (string) ($input['action'] ?? 'list');
        $productId  = $input['product_id'] ?? null;

        $customer = Customer::find($customerId);
        if (! $customer) {
            return $this->toolResponse(false, null, '客户不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        return match ($action) {
            'list'   => $this->listWishlist($customer, $input),
            'add'    => $this->addWishlist($customer, $productId),
            'remove' => $this->removeWishlist($customer, $productId),
            default  => $this->toolResponse(false, null, '不支持的操作类型', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT),
        };
    }

    private function listWishlist(Customer $customer, array $input): mixed
    {
        $pagination = $this->normalizePagination(
            (int) ($input['page'] ?? 1),
            (int) ($input['limit'] ?? 20)
        );

        $query = CustomerWishlist::query()
            ->select(['id', 'customer_id', 'product_id', 'created_at'])
            ->where('customer_id', $customer->id)
            ->with([
                'product:id,active',
                'product.description:id,product_id,name',
                'product.masterSku:id,product_id,price',
            ]);

        $total = $query->count();
        $items = $query->orderByDesc('created_at')
            ->skip(($pagination['page'] - 1) * $pagination['limit'])
            ->take($pagination['limit'])
            ->get();

        return $this->toolResponse(true, [
            'customer' => [
                'id'   => $customer->id,
                'name' => $customer->name,
            ],
            'items'     => $items->map(fn ($w) => [
                'id'         => $w->id,
                'product_id' => $w->product_id,
                'name'       => $w->product?->description?->name ?? '',
                'price'      => $w->product?->masterSku?->price  ?? 0,
                'active'     => $w->product?->active             ?? false,
                'created_at' => $w->created_at?->format('Y-m-d H:i:s'),
            ])->toArray(),
            'total'     => $total,
            'page'      => $pagination['page'],
            'last_page' => (int) ceil($total / $pagination['limit']),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    private function addWishlist(Customer $customer, ?int $productId): mixed
    {
        if (! $productId) {
            return $this->toolResponse(false, null, '请提供商品 ID', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $product = Product::query()
            ->select(['id'])
            ->with(['description:id,product_id,name'])
            ->find($productId);
        if (! $product) {
            return $this->toolResponse(false, null, '商品不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $alreadyExists = CustomerWishlist::where('customer_id', $customer->id)
            ->where('product_id', $productId)
            ->exists();

        if ($alreadyExists) {
            return $this->toolResponse(false, null, '该商品已在收藏列表中', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $wishlist = CustomerWishlist::create([
            'customer_id' => $customer->id,
            'product_id'  => $productId,
        ]);

        return $this->toolResponse(true, [
            'id'         => $wishlist->id,
            'product_id' => $productId,
            'name'       => $product->description?->name ?? '',
            'action'     => 'added',
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TEXT);
    }

    private function removeWishlist(Customer $customer, ?int $productId): mixed
    {
        if (! $productId) {
            return $this->toolResponse(false, null, '请提供商品 ID', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $deleted = CustomerWishlist::where('customer_id', $customer->id)
            ->where('product_id', $productId)
            ->delete();

        if (! $deleted) {
            return $this->toolResponse(false, null, '收藏记录不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        return $this->toolResponse(true, [
            'product_id' => $productId,
            'action'     => 'removed',
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TEXT);
    }

    public function getPermissionName(): string
    {
        return 'customer_read';
    }

    protected function requiresConfirmation(array $input): bool
    {
        $action     = (string) ($input['action'] ?? 'list');
        $customerId = (int) ($input['customer_id'] ?? 0);
        $productId  = (int) ($input['product_id'] ?? 0);

        if (! in_array($action, ['add', 'remove'], true)) {
            return false;
        }

        if ($customerId <= 0 || ! Customer::query()->whereKey($customerId)->exists()) {
            return false;
        }

        if ($productId <= 0) {
            return false;
        }

        if ($action === 'add') {
            return Product::query()->whereKey($productId)->exists()
                && ! CustomerWishlist::query()
                    ->where('customer_id', $customerId)
                    ->where('product_id', $productId)
                    ->exists();
        }

        return CustomerWishlist::query()
            ->where('customer_id', $customerId)
            ->where('product_id', $productId)
            ->exists();
    }

    protected function confirmationExtraItems(array $input): array
    {
        $action     = (string) ($input['action'] ?? 'list');
        $customerId = (int) ($input['customer_id'] ?? 0);
        $productId  = (int) ($input['product_id'] ?? 0);

        if (! in_array($action, ['add', 'remove'], true)) {
            return [];
        }

        $items = [[
            'label' => '收藏操作',
            'value' => $action === 'remove' ? '移除收藏' : '添加收藏',
        ]];

        if ($customerId > 0) {
            $customer = Customer::query()->select(['id', 'name', 'email'])->find($customerId);
            if ($customer) {
                $parts = array_values(array_filter([
                    trim((string) $customer->name),
                    trim((string) $customer->email),
                ], static fn ($part) => $part !== ''));
                $items[] = [
                    'label' => '目标客户',
                    'value' => "#{$customer->id}" . ($parts !== [] ? ' ' . implode(' / ', $parts) : ''),
                ];
            }
        }

        if ($productId > 0) {
            $product = Product::query()
                ->select(['id'])
                ->with(['description:id,product_id,name'])
                ->find($productId);

            if ($product) {
                $name    = trim((string) ($product->description?->name ?? ''));
                $items[] = [
                    'label' => '目标商品',
                    'value' => "#{$product->id}" . ($name !== '' ? " {$name}" : ''),
                ];
            } else {
                $items[] = [
                    'label' => '目标商品',
                    'value' => "#{$productId}",
                ];
            }
        }

        return $items;
    }

    protected function resolvePermissionName(array $input): string
    {
        return in_array(($input['action'] ?? 'list'), ['add', 'remove'], true)
            ? 'customer_write'
            : 'customer_read';
    }
}
