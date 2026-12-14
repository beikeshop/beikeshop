<?php

namespace Beike\Ai\Services\Tool\Tools\Customer;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Customer;
use Beike\Models\Rma;

/**
 * 客户退换货（RMA）查询工具
 *
 * 查询客户的退换货申请记录、统计分析退换货原因和频率。
 */
class CustomerRmaTool extends BaseTool
{
    public function description(): string
    {
        return '查询客户退换货（RMA）记录，支持按状态、类型筛选及统计分析';
    }

    public function schema($schema): array
    {
        return [
            'customer_id' => $schema
                ->integer()
                ->description('客户 ID')
                ->required(),
            'metric' => $schema
                ->string()
                ->description('分析指标：list（记录列表）、stats（统计分析）')
                ->enum(['list', 'stats'])
                ->default('list'),
            'status' => $schema
                ->string()
                ->description('RMA 状态：pending, processing, approved, rejected, completed')
                ->enum(['pending', 'processing', 'approved', 'rejected', 'completed']),
            'type' => $schema
                ->string()
                ->description('RMA 类型：refund（退款）、return（退货）')
                ->enum(['refund', 'return']),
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
        $metric     = (string) ($input['metric'] ?? 'list');

        $customer = Customer::find($customerId);
        if (! $customer) {
            return $this->toolResponse(false, null, '客户不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        return match ($metric) {
            'list'  => $this->listRmas($customer, $input),
            'stats' => $this->rmaStats($customer),
            default => $this->toolResponse(false, null, '不支持的分析类型', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT),
        };
    }

    private function listRmas(Customer $customer, array $input): mixed
    {
        $query = Rma::where('customer_id', $customer->id)
            ->with([
                'order:id,number',
                'reason:id,name',
            ]);

        // 状态筛选
        if (! empty($input['status'])) {
            $query->where('status', $input['status']);
        }

        // 类型筛选
        if (! empty($input['type'])) {
            $query->where('type', $input['type']);
        }

        $pagination = $this->normalizePagination(
            (int) ($input['page'] ?? 1),
            (int) ($input['limit'] ?? 20)
        );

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
            'items'     => $items->map(fn ($rma) => [
                'id'             => $rma->id,
                'order_id'       => $rma->order_id,
                'order_number'   => $rma->order?->number ?? '',
                'product_name'   => $rma->product_name,
                'sku'            => $rma->sku,
                'quantity'       => $rma->quantity,
                'type'           => $rma->type,
                'status'         => $rma->status,
                'reason'         => $rma->reason?->name ?? '',
                'comment'        => $rma->comment       ?? '',
                'express_com'    => $rma->express_com   ?? '',
                'express_no'     => $rma->express_no    ?? '',
                'created_at'     => $rma->created_at?->format('Y-m-d H:i:s'),
            ])->toArray(),
            'total'     => $total,
            'page'      => $pagination['page'],
            'last_page' => (int) ceil($total / $pagination['limit']),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    private function rmaStats(Customer $customer): mixed
    {
        $totalRmas   = Rma::where('customer_id', $customer->id)->count();
        $pendingRmas = Rma::where('customer_id', $customer->id)->where('status', 'pending')->count();

        // 按类型统计
        $typeStats = Rma::where('customer_id', $customer->id)
            ->selectRaw('type, COUNT(*) as count')
            ->groupBy('type')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->type => (int) $row->count])
            ->toArray();

        // 按状态统计
        $statusStats = Rma::where('customer_id', $customer->id)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->status => (int) $row->count])
            ->toArray();

        return $this->toolResponse(true, [
            'customer' => [
                'id'   => $customer->id,
                'name' => $customer->name,
            ],
            'total_rmas'    => $totalRmas,
            'pending_rmas'  => $pendingRmas,
            'by_type'       => $typeStats,
            'by_status'     => $statusStats,
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    public function getPermissionName(): string
    {
        return 'customer_read';
    }
}
