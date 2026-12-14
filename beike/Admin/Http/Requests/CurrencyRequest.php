<?php

namespace Beike\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CurrencyRequest extends FormRequest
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
        $currency = $this->route('currency');
        $currencyId = is_object($currency) && method_exists($currency, 'getKey')
            ? $currency->getKey()
            : $this->route('id');

        $codeRule = Rule::unique('currencies', 'code');
        if ($currencyId) {
            $codeRule->ignore($currencyId);
        }

        $rules = [
            'name'          => 'required',
            'code'          => ['required', 'max:16', $codeRule],
            'symbol_left'   => 'max:16',
            'symbol_right'  => 'max:16',
            'value'         => 'required',
            'decimal_place' => 'required|max:1',
        ];

        if ($this->id && $this->code == system_setting('base.currency')) {
            $rules['value'] = 'required|in:1';
        }

        return $rules;
    }

    public function attributes()
    {
        return [
            'name'          => trans('currency.name'),
            'code'          => trans('currency.code'),
            'symbol_left'   => trans('currency.symbol_left'),
            'symbol_right'  => trans('currency.symbol_right'),
            'value'         => trans('currency.value'),
            'decimal_place' => trans('currency.decimal_place'),
        ];
    }

    public function messages()
    {
        $messages          = parent::messages();
        $messages['value'] = trans('currency.error_value');
        $messages['code.unique'] = trans('currency.error_code');

        return $messages;
    }
}
