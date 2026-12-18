<?php

namespace Beike\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ForgottenRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'email'    => 'required|email:rfc',
            'code'     => ['required', 'string', 'regex:/^[0-9]{6}$/D'],
            'password' => 'required|confirmed',
        ];
    }

    public function attributes()
    {
        return [
            'password' => trans('customer.password'),
        ];
    }
}
