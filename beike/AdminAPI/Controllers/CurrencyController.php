<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Http\Requests\CurrencyRequest;
use Beike\Models\Currency;
use Beike\Models\Order;
use Beike\Repositories\CurrencyRepo;
use Beike\Repositories\SettingRepo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CurrencyController
{
    public function index(Request $request)
    {
        $data = [
            'currencies'       => CurrencyRepo::all(),
            'default_currency' => system_setting('base.currency'),
        ];

        return hook_filter('admin_api.currency.index.data', $data);
    }

    public function show(Request $request, Currency $currency)
    {
        return hook_filter('admin_api.currency.show.data', $currency);
    }

    public function store(CurrencyRequest $request): JsonResponse
    {
        try {
            $requestData = $this->handleParams($request);

            if ($request->get('default_currency')) {
                $this->storeDefaultCurrency($requestData);
            }

            $currency = CurrencyRepo::create($requestData);
            hook_action('admin_api.currency.store.after', ['currency' => $currency, 'request_data' => $requestData]);

            return json_success(trans('common.created_success'), $currency);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function update(CurrencyRequest $request, Currency $currency): JsonResponse
    {
        try {
            $requestData = $this->handleParams($request);

            if ($request->get('default_currency')) {
                $this->storeDefaultCurrency($requestData);
            }

            $currency = CurrencyRepo::update($currency->id, $requestData);
            hook_action('admin_api.currency.update.after', ['currency' => $currency, 'request_data' => $requestData]);

            return json_success(trans('common.updated_success'), $currency);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function destroy(Request $request, Currency $currency): JsonResponse
    {
        try {
            if (Order::query()->where('currency_code', $currency->code)->exists()) {
                throw new \Exception(trans('admin/currency.order_exist'));
            }

            if (system_setting('base.currency') == $currency->code) {
                throw new \Exception(trans('admin/currency.default_exist'));
            }

            CurrencyRepo::delete($currency->id);
            hook_action('admin_api.currency.destroy.after', $currency);

            return json_success(trans('common.deleted_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function setDefault(Request $request, Currency $currency): JsonResponse
    {
        try {
            $this->storeDefaultCurrency($currency->toArray());

            return json_success(trans('common.updated_success'), $currency);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    private function handleParams(Request $request): array
    {
        return [
            'name'          => $request->get('name', ''),
            'code'          => $request->get('code', ''),
            'symbol_left'   => $request->get('symbol_left', ''),
            'symbol_right'  => $request->get('symbol_right', ''),
            'decimal_place' => (float) $request->get('decimal_place', 0),
            'value'         => (float) $request->get('value', 1),
            'active'        => (bool) $request->get('active', true),
        ];
    }

    private function storeDefaultCurrency(array $currency): void
    {
        if ((float) $currency['value'] != 1) {
            throw new \Exception(trans('admin/currency.default_currency_error'));
        }

        SettingRepo::storeValue('currency', $currency['code']);
    }
}
