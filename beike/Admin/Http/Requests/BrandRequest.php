<?php

namespace Beike\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BrandRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'       => 'required|max:255',
            'first'      => 'max:1',
            'logo'       => 'max:500',
            'sort_order' => 'integer',
            'active'     => 'boolean',
        ];
    }

    public function attributes(): array
    {
        return [
            'name'       => trans('brand.name'),
            'first'      => trans('brand.first'),
            'logo'       => trans('brand.logo'),
            'sort_order' => trans('brand.sort_order'),
            'active'     => trans('brand.active'),
        ];
    }
}
