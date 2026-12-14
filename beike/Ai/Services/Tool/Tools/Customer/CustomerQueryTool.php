<?php

namespace Beike\Ai\Services\Tool\Tools\Customer;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Customer;

/**
 * 客户查询工具
 *
 * 支持按客户ID、邮箱、关键词查询客户列表或单个客户详情。
 * 返回数据包含客户基本信息、地址和订单统计。
 */
class CustomerQueryTool extends BaseTool
{
    public function description(): string
    {
        return '查询客户列表或客户详情，支持按客户ID、邮箱、关键词搜索';
    }

    public function schema($schema): array
    {
        return [
            'customer_id' => $schema->integer()->description('客户ID（查询单个客户时使用）'),
            'email'       => $schema->string()->description('邮箱地址'),
            'keyword'     => $schema->string()->description('搜索关键词（姓名、邮箱）'),
            'page'        => $schema->integer()->description('页码')->default(1),
            'limit'       => $schema->integer()->description('每页数量')->default(20),
        ];
    }

    protected function doHandle(array $input): mixed
    {
        $customerId = $input['customer_id'] ?? null;
        $email      = $input['email']       ?? null;

        // 查询单个客户
        if ($customerId || $email) {
            return $this->querySingleCustomer($customerId, $email);
        }

        // 查询客户列表
        return $this->queryCustomerList($input);
    }

    private function querySingleCustomer(?int $customerId, ?string $email): mixed
    {
        $query = Customer::query()
            ->select(['id', 'name', 'email', 'created_at'])
            ->with(['addresses:id,customer_id,name,phone,address_1,address_2,city,zipcode']);

        if ($customerId) {
            $query->where('id', $customerId);
        }

        if ($email) {
            $query->where('email', $email);
        }

        $customer = $query->first();

        if (! $customer) {
            return $this->toolResponse(false, null, '未找到指定客户', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $orderStats = $customer->orders()
            ->whereIn('status', ['paid', 'shipped', 'completed'])
            ->selectRaw('COUNT(*) as order_count, COALESCE(SUM(total), 0) as total_spent')
            ->first();

        return $this->toolResponse(true, [
            'id'          => $customer->id,
            'name'        => $customer->name,
            'email'       => $this->maskEmail($customer->email),
            'created_at'  => $customer->created_at->format('Y-m-d H:i:s'),
            'order_count' => (int) ($orderStats->order_count ?? 0),
            'total_spent' => round((float) ($orderStats->total_spent ?? 0), 2),
            'addresses'   => $customer->addresses->map(fn ($addr) => [
                'name'    => $addr->name,
                'phone'   => $this->maskPhone($addr->phone ?? ''),
                'address' => $addr->address_1 . ($addr->address_2 ? ' ' . $addr->address_2 : ''),
                'city'    => $addr->city,
                'zipcode' => $addr->zipcode,
            ])->toArray(),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_CARD);
    }

    private function queryCustomerList(array $input): mixed
    {
        $query = Customer::query()
            ->select([
                'customers.id',
                'customers.name',
                'customers.email',
                'customers.created_at',
            ])
            ->selectRaw('COUNT(DISTINCT CASE WHEN orders.status IN ("paid", "shipped", "completed") THEN orders.id END) as order_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN orders.status IN ("paid", "shipped", "completed") THEN orders.total END), 0) as total_spent')
            ->leftJoin('orders', 'customers.id', '=', 'orders.customer_id')
            ->groupBy('customers.id', 'customers.name', 'customers.email', 'customers.created_at');

        // 关键词搜索 - 转义 LIKE 通配符
        if (! empty($input['keyword'])) {
            $keyword = $this->escapeLike((string) $input['keyword']);
            $query->where(function ($q) use ($keyword) {
                $q->where('customers.name', 'like', "%{$keyword}%")
                    ->orWhere('customers.email', 'like', "%{$keyword}%");
            });
        }

        // 分页
        $pagination = $this->normalizePagination(
            (int) ($input['page'] ?? 1),
            (int) ($input['limit'] ?? 20)
        );

        $customers = $query->orderByDesc('customers.created_at')
            ->paginate($pagination['limit'], ['*'], 'page', $pagination['page']);

        return $this->toolResponse(true, [
            'items'     => collect($customers->items())->map(fn ($customer) => [
                'id'          => $customer->id,
                'name'        => $customer->name,
                'email'       => $this->maskEmail($customer->email),
                'created_at'  => $customer->created_at->format('Y-m-d'),
                'order_count' => (int) $customer->order_count,
                'total_spent' => round((float) $customer->total_spent, 2),
            ])->toArray(),
            'total'     => $customers->total(),
            'page'      => $customers->currentPage(),
            'last_page' => $customers->lastPage(),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    private function maskPhone(string $phone): string
    {
        $len = strlen($phone);
        if ($len <= 4) {
            return '****';
        }
        if ($len <= 7) {
            return substr($phone, 0, 2) . '****' . substr($phone, -1);
        }

        return substr($phone, 0, 3) . '****' . substr($phone, -2);
    }

    public function getPermissionName(): string
    {
        return 'customer_read';
    }
}
