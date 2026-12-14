<?php

namespace Beike\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveAiSettingsRequest extends FormRequest
{
    /**
     * @var array<int, string>
     */
    private array $allowedKeys = [
        'responseLength',
    ];

    public function authorize(): bool
    {
        return (bool) current_user();
    }

    public function rules(): array
    {
        return [
            'responseLength' => ['sometimes', 'string', 'in:concise,balanced,detailed'],
        ];
    }

    public function messages(): array
    {
        return [
            'responseLength.in' => '回复风格参数无效',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $unexpectedKeys = array_diff(array_keys($this->all()), $this->allowedKeys);

            foreach ($unexpectedKeys as $key) {
                $validator->errors()->add($key, '包含不支持的设置项');
            }
        });
    }
}
