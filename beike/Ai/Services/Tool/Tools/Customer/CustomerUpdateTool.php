<?php

namespace Beike\Ai\Services\Tool\Tools\Customer;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Customer;
use Beike\Repositories\CustomerRepo;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CustomerUpdateTool extends BaseTool
{
    public function description(): string
    {
        return '更新已有客户的基础信息，支持客户名称、邮箱、密码、客户组、审核状态和启用状态';
    }

    public function schema($schema): array
    {
        return [
            'customer_id'       => $schema->integer()->description('客户 ID')->required(),
            'name'              => $schema->string()->description('客户名称'),
            'email'             => $schema->string()->description('客户邮箱'),
            'password'          => $schema->string()->description('登录密码'),
            'customer_group_id' => $schema->integer()->description('客户组 ID'),
            'status'            => $schema->string()
                ->description('审核状态：pending, approved, rejected')
                ->enum(Customer::STATUSES),
            'active' => $schema->boolean()->description('是否启用'),
        ];
    }

    protected function doHandle(array $input): mixed
    {
        $customerId = (int) ($input['customer_id'] ?? 0);
        $validator  = Validator::make($input, [
            'customer_id'       => ['required', 'integer', 'exists:customers,id'],
            'name'              => ['sometimes', 'filled', 'string', 'max:64'],
            'email'             => ['sometimes', 'filled', 'email:rfc', Rule::unique('customers', 'email')->ignore($customerId)],
            'password'          => ['sometimes', 'nullable', 'string', 'max:64'],
            'customer_group_id' => ['sometimes', 'integer', 'exists:customer_groups,id'],
            'status'            => ['sometimes', Rule::in(Customer::STATUSES)],
            'active'            => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->toolResponse(false, null, $validator->errors()->first(), ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $customer = Customer::query()->find($customerId);
        if (! $customer) {
            return $this->toolResponse(false, null, '客户不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $data = [];

        foreach (['name', 'email', 'customer_group_id', 'status'] as $field) {
            if (array_key_exists($field, $input)) {
                $data[$field] = $input[$field];
            }
        }

        if (array_key_exists('active', $input)) {
            $data['active'] = (bool) $input['active'];
        }

        if (array_key_exists('password', $input) && trim((string) $input['password']) !== '') {
            $data['password']                 = (string) $input['password'];
            $data['last_password_changed_at'] = now();
        }

        if ($data === []) {
            return $this->toolResponse(false, null, '没有要更新的字段', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        CustomerRepo::update($customer, $data);
        $customer->refresh();

        return $this->toolResponse(true, [
            'id'                => $customer->id,
            'name'              => $customer->name,
            'email'             => $customer->email,
            'customer_group_id' => $customer->customer_group_id,
            'status'            => $customer->status,
            'active'            => (bool) $customer->active,
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TEXT);
    }

    protected function requiresConfirmation(array $input): bool
    {
        return $this->resolveChangedFieldLabels($input) !== [];
    }

    private function resolveChangedFieldLabels(array $input): array
    {
        $labels = [];
        $map    = [
            'name'              => '名称',
            'email'             => '邮箱',
            'password'          => '密码',
            'customer_group_id' => '客户组',
            'status'            => '审核状态',
            'active'            => '启用状态',
        ];

        foreach ($map as $key => $label) {
            if (array_key_exists($key, $input)) {
                $labels[] = $label;
            }
        }

        return $labels;
    }

    protected function confirmationExtraItems(array $input): array
    {
        $fields = $this->resolveChangedFieldLabels($input);

        if ($fields === []) {
            return [];
        }

        return [[
            'label' => '修改字段',
            'value' => implode('、', $fields),
        ]];
    }
}
