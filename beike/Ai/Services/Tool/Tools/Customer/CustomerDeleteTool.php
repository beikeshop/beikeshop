<?php

namespace Beike\Ai\Services\Tool\Tools\Customer;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Customer;
use Beike\Repositories\CustomerRepo;

class CustomerDeleteTool extends BaseTool
{
    public function description(): string
    {
        return '软删除客户，删除后仍可通过后台恢复';
    }

    public function schema($schema): array
    {
        return [
            'customer_id' => $schema->integer()->description('客户 ID')->required(),
        ];
    }

    protected function doHandle(array $input): mixed
    {
        $customerId = (int) ($input['customer_id'] ?? 0);
        $customer   = Customer::query()->find($customerId);

        if (! $customer) {
            return $this->toolResponse(false, null, '客户不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        CustomerRepo::delete($customer->id);

        return $this->toolResponse(true, [
            'id'      => $customer->id,
            'deleted' => true,
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TEXT);
    }

    protected function requiresConfirmation(array $input): bool
    {
        $customerId = (int) ($input['customer_id'] ?? 0);

        return $customerId > 0 && Customer::query()->whereKey($customerId)->exists();
    }

    protected function confirmationExtraItems(array $input): array
    {
        $customerId = (int) ($input['customer_id'] ?? 0);
        if ($customerId <= 0) {
            return [];
        }

        $customer = Customer::query()
            ->select(['id', 'name', 'email'])
            ->find($customerId);

        if (! $customer) {
            return [[
                'label' => '目标客户',
                'value' => "#{$customerId}",
            ]];
        }

        $name  = trim((string) $customer->name);
        $email = trim((string) $customer->email);
        $parts = array_values(array_filter([$name, $email], static fn ($part) => $part !== ''));
        $value = "#{$customer->id}" . ($parts !== [] ? ' ' . implode(' / ', $parts) : '');

        return [[
            'label' => '目标客户',
            'value' => $value,
        ]];
    }
}
