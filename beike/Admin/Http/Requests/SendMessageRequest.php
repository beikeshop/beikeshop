<?php

namespace Beike\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) current_user();
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['scene' => $this->input('scene', 'admin')]);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $messageMaxLength = max((int) system_setting('base.ai_message_max_length', 500), 1);

        return [
            'message'                              => ['nullable', 'string', 'max:' . $messageMaxLength, 'required_without:confirmation_payload'],
            'conversation_id'                      => ['nullable', 'string', 'max:100'],
            'force_new'                            => ['nullable', 'boolean'],
            'client_session_id'                    => ['nullable', 'string', 'max:100'],
            'scene'                                => ['required', 'string', 'max:50'],
            'confirmation_payload'                 => ['nullable', 'array'],
            'confirmation_payload.confirmation_id' => ['nullable', 'string', 'max:100'],
            'confirmation_payload.tool_name'       => ['nullable', 'string', 'max:100', 'required_with:confirmation_payload'],
            'confirmation_payload.arguments'       => ['nullable', 'array'],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     */
    public function messages(): array
    {
        $messageMaxLength = max((int) system_setting('base.ai_message_max_length', 500), 1);

        return [
            'message.required_without' => '请输入消息内容',
            'message.max'              => "消息长度不能超过 {$messageMaxLength} 字符",
        ];
    }
}
