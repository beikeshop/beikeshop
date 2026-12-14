<?php

/**
 * Stripe payment service.
 *
 * @copyright 2022 beikeshop.com - All Rights Reserved
 * @link https://beikeshop.com
 */

namespace Plugin\Stripe\Services;

use Beike\Models\Country;
use Beike\Repositories\OrderPaymentRepo;
use Beike\Shop\Services\PaymentService;
use Stripe\Customer;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;
use Stripe\StripeClient;

class StripeService extends PaymentService
{
    public const ZERO_DECIMAL = [
        'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA',
        'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF',
    ];

    private StripeClient $stripeClient;

    /** @throws \Exception */
    public function __construct($order)
    {
        parent::__construct($order);
        $apiKey = plugin_setting('stripe.secret_key');
        if (empty($apiKey)) {
            throw new \Exception('Invalid stripe secret key');
        }
        $this->stripeClient = new StripeClient($apiKey);
    }

    /** @throws ApiErrorException */
    public function createWebPaymentIntent(): PaymentIntent
    {
        $parameters = [
            'amount'                    => $this->getAmount(),
            'currency'                  => strtolower($this->order->currency_code),
            'automatic_payment_methods' => ['enabled' => true],
            'metadata'                  => ['order_number' => $this->order->number],
            'shipping'                  => $this->getShippingAddress(),
        ];

        // Reuse the key only when every Stripe request parameter is unchanged.
        $idempotencyKey = 'beikeshop-web-' . hash('sha256', json_encode($parameters));

        return $this->stripeClient->paymentIntents->create($parameters, [
            'idempotency_key' => $idempotencyKey,
        ]);
    }

    /**
     * @throws ApiErrorException
     * @throws \Exception
     */
    public function capture($paymentData): bool
    {
        $paymentIntentId = self::getPaymentIntentId($paymentData);

        $paymentIntent = $this->stripeClient->paymentIntents->retrieve($paymentIntentId);

        return $paymentIntent->livemode                         === ! (bool) plugin_setting('stripe.test_mode')
            && $paymentIntent->status                           === 'succeeded'
            && ($paymentIntent->metadata['order_number'] ?? '') === $this->order->number
            && $paymentIntent->amount                           === $this->getAmount()
            && strtolower($paymentIntent->currency)             === strtolower($this->order->currency_code);
    }

    public static function getPaymentIntentId(array $paymentData): string
    {
        $paymentIntentId = (string) ($paymentData['payment_intent_id'] ?? '');
        if ($paymentIntentId !== '') {
            return $paymentIntentId;
        }

        $clientSecret   = (string) ($paymentData['paymentIntent'] ?? '');
        $secretPosition = strpos($clientSecret, '_secret');
        if ($secretPosition === false) {
            throw new \Exception('Invalid paymentIntent');
        }

        return substr($clientSecret, 0, $secretPosition);
    }

    /** @throws ApiErrorException */
    private function createCustomer(): Customer
    {
        $paymentCountry = Country::query()->find($this->order->payment_country_id);

        return $this->stripeClient->customers->create([
            'email'       => $this->order->email,
            'description' => setting('base.meta_title'),
            'name'        => $this->order->customer_name,
            'phone'       => $this->order->shipping_telephone,
            'address'     => [
                'city'        => $this->order->payment_city,
                'country'     => $paymentCountry->code ?? '',
                'line1'       => $this->order->payment_address_1,
                'line2'       => $this->order->payment_address_2,
                'postal_code' => $this->order->payment_zipcode,
                'state'       => $this->order->payment_zone,
            ],
            'shipping' => $this->getShippingAddress(),
            'metadata' => ['order_number' => $this->order->number],
        ]);
    }

    private function getShippingAddress(): array
    {
        $shippingCountry = Country::query()->find($this->order->shipping_country_id);

        return [
            'name'    => $this->order->shipping_customer_name,
            'phone'   => $this->order->shipping_telephone,
            'address' => [
                'city'        => $this->order->shipping_city,
                'country'     => $shippingCountry->code ?? '',
                'line1'       => $this->order->shipping_address_1,
                'line2'       => $this->order->shipping_address_2,
                'postal_code' => $this->order->shipping_zipcode,
                'state'       => $this->order->shipping_zone,
            ],
        ];
    }

    /** @throws ApiErrorException */
    public function getMobilePaymentData(): array
    {
        $stripeCustomer = $this->createCustomer();
        $paymentIntent  = $this->createPaymentIntent($stripeCustomer);
        OrderPaymentRepo::createOrUpdatePayment($this->order->id, [
            'transaction_id' => $paymentIntent->id,
            'request'        => ['payment_intent_id' => $paymentIntent->id],
        ]);

        return [
            'isAllowDelay'   => true,
            'merchantName'   => system_setting('base.meta_title'),
            'paymentIntent'  => $paymentIntent->client_secret,
            'publishKey'     => plugin_setting('stripe.publishable_key'),
            'billingDetails' => $this->getBillingDetails(),
        ];
    }

    private function getBillingDetails(): array
    {
        $order          = $this->order;
        $paymentCountry = Country::query()->find($order->payment_country_id);

        return [
            'name'    => $order->customer_name,
            'email'   => $order->email,
            'phone'   => $order->telephone ?: $order->payment_telephone,
            'address' => [
                'city'       => $order->payment_city,
                'country'    => $paymentCountry->code ?? '',
                'line1'      => $order->payment_address_1,
                'line2'      => $order->payment_address_2,
                'postalCode' => $order->payment_zipcode,
                'state'      => $order->payment_zone,
            ],
        ];
    }

    /** @throws ApiErrorException */
    public function createPaymentIntent(Customer $stripeCustomer): PaymentIntent
    {
        return $this->stripeClient->paymentIntents->create([
            'amount'                    => $this->getAmount(),
            'currency'                  => strtolower($this->order->currency_code),
            'automatic_payment_methods' => ['enabled' => true],
            'customer'                  => $stripeCustomer->id,
            'metadata'                  => ['order_number' => $this->order->number],
            'shipping'                  => $this->getShippingAddress(),
        ]);
    }

    private function getAmount(): int
    {
        if (in_array(strtoupper($this->order->currency_code), self::ZERO_DECIMAL)) {
            return (int) floor($this->order->total);
        }

        return (int) round(round($this->order->total, 2) * 100);
    }
}
