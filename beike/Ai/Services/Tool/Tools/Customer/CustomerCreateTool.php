<?php

namespace Beike\Ai\Services\Tool\Tools\Customer;

use Beike\Admin\Services\CustomerService;
use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Customer;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CustomerCreateTool extends BaseTool
{
    public function description(): string
    {
        return '新增客户，支持设置客户名称、邮箱、密码、客户组、审核状态和启用状态';
    }

    public function schema($schema): array
    {
        return [
            'name'              => $schema->string()->description('客户名称')->required(),
            'email'             => $schema->string()->description('客户邮箱')->required(),
            'password'          => $schema->string()->description('登录密码')->required(),
            'customer_group_id' => $schema->integer()->description('客户组 ID')->required(),
            'status'            => $schema->string()
                ->description('审核状态：pending, approved, rejected')
                ->enum(Customer::STATUSES)
                ->default('approved'),
            'active' => $schema->boolean()->description('是否启用')->default(true),
        ];
    }

    protected function doHandle(array $input): mixed
    {
        $validator = Validator::make($input, [
            'name'              => ['required', 'string', 'max:64'],
            'email'             => ['required', 'email:rfc', 'unique:customers,email'],
            'password'          => ['required', 'string', 'max:64'],
            'customer_group_id' => ['required', 'integer', 'exists:customer_groups,id'],
            'status'            => ['nullable', Rule::in(Customer::STATUSES)],
            'active'            => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->toolResponse(false, null, $validator->errors()->first(), ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $validated           = $validator->validated();
        $validated['status'] = (string) ($validated['status'] ?? 'approved');
        $validated['active'] = (bool) ($validated['active'] ?? true);

        $customer = CustomerService::create($validated);

        return $this->toolResponse(true, [
            'id'                => $customer->id,
            'name'              => $customer->name,
            'email'             => $customer->email,
            'customer_group_id' => $customer->customer_group_id,
            'status'            => $customer->status,
            'active'            => (bool) $customer->active,
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TEXT);
    }
}
