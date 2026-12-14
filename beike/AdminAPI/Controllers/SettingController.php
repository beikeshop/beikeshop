<?php

namespace Beike\AdminAPI\Controllers;

use Beike\Admin\Services\SettingService;
use Beike\Libraries\Weight;
use Beike\Repositories\CountryRepo;
use Beike\Repositories\CurrencyRepo;
use Beike\Repositories\CustomerGroupRepo;
use Beike\Repositories\LanguageRepo;
use Beike\Repositories\SettingRepo;
use Beike\Services\ApiTokenService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController
{
    protected array $basicKeys = [
        'store_name',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'telephone',
        'email',
        'guide',
        'maintenance_mode',
        'app_debug',
        'app_timezone',
        'cdn_url',
        'head_code',
    ];

    protected array $storeKeys = [
        'country_id',
        'zone_id',
        'currency',
        'locale',
        'weight',
        'default_customer_group_id',
        'admin_name',
        'product_per_page',
        'product_image_origin_width',
        'product_image_origin_height',
        'hot_keywords',
        'captcha_registration',
    ];

    protected array $checkoutKeys = [
        'show_price_after_login',
        'guest_checkout',
        'customer_approved',
        'address_phoner_equired',
        'address_post_code',
        'tax',
        'tax_address',
        'rate_api_key',
        'order_auto_cancel',
        'order_auto_complete',
    ];

    protected array $pictureKeys = [
        'logo',
        'admin_logo',
        'favicon',
        'placeholder',
    ];

    protected array $mailKeys = [
        'use_queue',
        'mail_engine',
        'smtp',
        'sendmail',
        'mailgun',
        'sendcloud',
        'sendgrid',
        'mail_alert',
        'mail_customer',
    ];

    protected array $expressKeys = [
        'express_company',
    ];

    protected array $aiKeys = [
        'ai_agent_name',
        'ai_agent_icon',
        'ai_enabled_admin',
        'ai_suggest_enabled',
        'ai_provider',
        'ai_api_key',
        'ai_custom_name',
        'ai_custom_models',
        'ai_api_endpoint',
        'ai_model',
        'ai_message_max_length',
    ];

    protected array $ucpAuthKeys = [
        'ucp_oauth_enabled',
        'ucp_oauth_client_id',
        'ucp_oauth_client_secret',
    ];

    protected array $systemAuthorizationKeys = [
        'license_code',
        'license_expired_at',
        'developer_token',
        'signature_secret',
    ];

    public function index(Request $request)
    {
        $settings = SettingRepo::getGroupedSettings();

        if ($type = $request->get('type')) {
            $settings = $settings[$type] ?? [];
        }

        if ($space = $request->get('space')) {
            $settings = $settings[$space] ?? [];
        }

        return hook_filter('admin_api.setting.index.data', ['settings' => $settings]);
    }

    public function update(Request $request): JsonResponse
    {
        try {
            SettingService::storeSettings($request->all());

            return json_success(trans('common.updated_success'));
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function basic()
    {
        return hook_filter('admin_api.setting.basic.data', [
            'settings'  => $this->getSectionSettings($this->basicKeys),
            'timezones' => $this->getTimezones(),
        ]);
    }

    public function updateBasic(Request $request): JsonResponse
    {
        return $this->updateSection($request, $this->basicKeys);
    }

    public function store()
    {
        $weightUnits = array_map(function ($value) {
            return ['code' => $value, 'name' => trans('product.' . $value)];
        }, Weight::getWeightUnits());

        return hook_filter('admin_api.setting.store.data', [
            'settings'        => $this->getSectionSettings($this->storeKeys),
            'countries'       => CountryRepo::listEnabled(),
            'currencies'      => CurrencyRepo::listEnabled(),
            'languages'       => LanguageRepo::enabled()->toArray(),
            'customer_groups' => CustomerGroupRepo::list(),
            'weight_classes'  => $weightUnits,
        ]);
    }

    public function updateStore(Request $request): JsonResponse
    {
        return $this->updateSection($request, $this->storeKeys);
    }

    public function checkout()
    {
        return hook_filter('admin_api.setting.checkout.data', [
            'settings'    => $this->getSectionSettings($this->checkoutKeys),
            'tax_address' => [
                ['value' => 'shipping', 'label' => trans('admin/setting.shipping_address')],
                ['value' => 'payment', 'label' => trans('admin/setting.payment_address')],
            ],
        ]);
    }

    public function updateCheckout(Request $request): JsonResponse
    {
        return $this->updateSection($request, $this->checkoutKeys, true);
    }

    public function picture()
    {
        return hook_filter('admin_api.setting.picture.data', [
            'settings' => $this->getSectionSettings($this->pictureKeys),
        ]);
    }

    public function updatePicture(Request $request): JsonResponse
    {
        return $this->updateSection($request, $this->pictureKeys);
    }

    public function mail()
    {
        return hook_filter('admin_api.setting.mail.data', [
            'settings'     => $this->getSectionSettings($this->mailKeys),
            'mail_engines' => [
                ['name' => trans('admin/builder.text_no'), 'code' => ''],
                ['name' => 'SMTP', 'code' => 'smtp'],
                ['name' => 'Sendmail', 'code' => 'sendmail'],
                ['name' => 'Mailgun', 'code' => 'mailgun'],
                ['name' => 'SendCloud', 'code' => 'sendcloud'],
                ['name' => 'Log', 'code' => 'log'],
            ],
        ]);
    }

    public function updateMail(Request $request): JsonResponse
    {
        return $this->updateSection($request, $this->mailKeys);
    }

    public function express()
    {
        return hook_filter('admin_api.setting.express.data', [
            'settings' => $this->getSectionSettings($this->expressKeys),
        ]);
    }

    public function updateExpress(Request $request): JsonResponse
    {
        return $this->updateSection($request, $this->expressKeys);
    }

    public function ai()
    {
        return hook_filter('admin_api.setting.ai.data', [
            'settings' => $this->getSectionSettings($this->aiKeys),
        ]);
    }

    public function updateAi(Request $request): JsonResponse
    {
        return $this->updateSection($request, $this->aiKeys);
    }

    public function ucpAuth()
    {
        return hook_filter('admin_api.setting.ucp_auth.data', [
            'settings' => $this->getSectionSettings($this->ucpAuthKeys),
            'docs'     => [
                [
                    'label' => trans('admin/setting.ucp_auth_doc_home'),
                    'url'   => 'https://ucp.dev/',
                ],
                [
                    'label' => trans('admin/setting.ucp_auth_doc_overview'),
                    'url'   => 'https://ucp.dev/specification/overview/',
                ],
                [
                    'label' => trans('admin/setting.ucp_auth_doc_concepts'),
                    'url'   => 'https://ucp.dev/documentation/core-concepts/',
                ],
                [
                    'label' => trans('admin/setting.ucp_auth_doc_mcp_oauth2'),
                    'url'   => 'https://modelcontextprotocol.io/extensions/auth/oauth-client-credentials',
                ],
                [
                    'label' => trans('admin/setting.ucp_auth_doc_oauth2'),
                    'url'   => 'https://www.rfc-editor.org/rfc/rfc6749',
                ],
                [
                    'label' => trans('admin/setting.ucp_auth_doc_bearer'),
                    'url'   => 'https://www.rfc-editor.org/rfc/rfc6750',
                ],
            ],
        ]);
    }

    public function updateUcpAuth(Request $request): JsonResponse
    {
        return $this->updateSection($request, $this->ucpAuthKeys);
    }

    public function systemAuthorization()
    {
        $settings                      = $this->getSectionSettings($this->systemAuthorizationKeys);
        $settings['signature_status']  = [
            'has_secret'     => ! empty($settings['signature_secret']),
            'secret_length'  => ! empty($settings['signature_secret']) ? strlen((string) $settings['signature_secret']) : 0,
            'secret_preview' => ! empty($settings['signature_secret']) ? $this->buildSecretPreview((string) $settings['signature_secret']) : '',
        ];

        return hook_filter('admin_api.setting.system_authorization.data', [
            'settings' => $settings,
        ]);
    }

    public function updateSystemAuthorization(Request $request): JsonResponse
    {
        return $this->updateSection($request, $this->systemAuthorizationKeys);
    }

    public function storeDeveloperToken(Request $request): JsonResponse
    {
        $developerToken           = (string) $request->get('developer_token');
        $normalizedDeveloperToken = $this->normalizeDeveloperToken($developerToken);

        if ($normalizedDeveloperToken === '') {
            return json_fail(trans('admin/setting.developer_token_required'));
        }

        try {
            $result = $this->storeDeveloperTokenAndSyncSignatureSecret($developerToken);

            return json_success($result['message'], $result['data']);
        } catch (Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    public function fetchSignatureSecret(): JsonResponse
    {
        try {
            $secret = $this->makeApiTokenService()->fetchSignatureSecret();

            return json_success(trans('admin/setting.signature_secret_fetch_success'), [
                'secret_length'  => strlen($secret),
                'secret_preview' => $this->buildSecretPreview($secret),
            ]);
        } catch (Exception $e) {
            return json_fail(trans('admin/setting.signature_secret_fetch_failed') . ': ' . $e->getMessage());
        }
    }

    public function getSignatureSecretStatus(): JsonResponse
    {
        try {
            $secret = (string) system_setting('base.signature_secret');

            return json_success(trans('admin/setting.signature_secret_status_fetch_success'), [
                'has_secret'     => ! empty($secret),
                'secret_length'  => $secret ? strlen($secret) : 0,
                'secret_preview' => $secret ? $this->buildSecretPreview($secret) : '',
            ]);
        } catch (Exception $e) {
            return json_fail(trans('admin/setting.signature_secret_status_fetch_failed') . ': ' . $e->getMessage());
        }
    }

    protected function updateSection(Request $request, array $allowedKeys, bool $normalizeCheckout = false): JsonResponse
    {
        $settings = $request->only($allowedKeys);

        if ($normalizeCheckout && ! empty($settings['show_price_after_login'])) {
            $settings['guest_checkout'] = false;
        }

        try {
            SettingService::storeSettings($settings);

            return json_success(trans('common.updated_success'));
        } catch (Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    protected function getSectionSettings(array $keys): array
    {
        $baseSettings = SettingRepo::getGroupedSettings()['system']['base'] ?? [];
        $data         = [];

        foreach ($keys as $key) {
            $data[$key] = $baseSettings[$key] ?? null;
        }

        return $data;
    }

    protected function getTimezones(): array
    {
        return [
            ['value' => 'UTC', 'label' => 'UTC'],
            ['value' => 'Africa/Cairo', 'label' => 'Africa/Cairo'],
            ['value' => 'Africa/Johannesburg', 'label' => 'Africa/Johannesburg'],
            ['value' => 'Africa/Lagos', 'label' => 'Africa/Lagos'],
            ['value' => 'Africa/Nairobi', 'label' => 'Africa/Nairobi'],
            ['value' => 'America/Chicago', 'label' => 'America/Chicago'],
            ['value' => 'America/Denver', 'label' => 'America/Denver'],
            ['value' => 'America/Los_Angeles', 'label' => 'America/Los_Angeles'],
            ['value' => 'America/New_York', 'label' => 'America/New_York'],
            ['value' => 'America/Sao_Paulo', 'label' => 'America/Sao_Paulo'],
            ['value' => 'Asia/Bangkok', 'label' => 'Asia/Bangkok'],
            ['value' => 'Asia/Dubai', 'label' => 'Asia/Dubai'],
            ['value' => 'Asia/Hong_Kong', 'label' => 'Asia/Hong_Kong'],
            ['value' => 'Asia/Jakarta', 'label' => 'Asia/Jakarta'],
            ['value' => 'Asia/Kolkata', 'label' => 'Asia/Kolkata'],
            ['value' => 'Asia/Seoul', 'label' => 'Asia/Seoul'],
            ['value' => 'Asia/Shanghai', 'label' => 'Asia/Shanghai'],
            ['value' => 'Asia/Tokyo', 'label' => 'Asia/Tokyo'],
            ['value' => 'Australia/Melbourne', 'label' => 'Australia/Melbourne'],
            ['value' => 'Australia/Perth', 'label' => 'Australia/Perth'],
            ['value' => 'Australia/Sydney', 'label' => 'Australia/Sydney'],
            ['value' => 'Europe/Amsterdam', 'label' => 'Europe/Amsterdam'],
            ['value' => 'Europe/Athens', 'label' => 'Europe/Athens'],
            ['value' => 'Europe/Berlin', 'label' => 'Europe/Berlin'],
            ['value' => 'Europe/Istanbul', 'label' => 'Europe/Istanbul'],
            ['value' => 'Europe/London', 'label' => 'Europe/London'],
            ['value' => 'Europe/Madrid', 'label' => 'Europe/Madrid'],
            ['value' => 'Europe/Moscow', 'label' => 'Europe/Moscow'],
            ['value' => 'Europe/Paris', 'label' => 'Europe/Paris'],
            ['value' => 'Europe/Rome', 'label' => 'Europe/Rome'],
            ['value' => 'Europe/Stockholm', 'label' => 'Europe/Stockholm'],
            ['value' => 'Europe/Vienna', 'label' => 'Europe/Vienna'],
            ['value' => 'Europe/Warsaw', 'label' => 'Europe/Warsaw'],
            ['value' => 'Pacific/Auckland', 'label' => 'Pacific/Auckland'],
            ['value' => 'Pacific/Honolulu', 'label' => 'Pacific/Honolulu'],
        ];
    }

    protected function storeDeveloperTokenAndSyncSignatureSecret(string $developerToken): array
    {
        $normalizedDeveloperToken = $this->normalizeDeveloperToken($developerToken);

        if ($normalizedDeveloperToken === '') {
            return [
                'message' => trans('admin/setting.developer_token_required'),
                'data'    => [
                    'developer_token_saved'         => false,
                    'signature_secret_auto_fetched' => false,
                ],
            ];
        }

        $previousDeveloperToken = $this->normalizeDeveloperToken((string) (system_setting('base.developer_token') ?? ''));
        SettingRepo::storeValue('developer_token', $normalizedDeveloperToken);

        if ($previousDeveloperToken !== '' && $previousDeveloperToken !== $normalizedDeveloperToken) {
            $this->makeApiTokenService()->clearTokens();
        }

        try {
            $secret = $this->makeApiTokenService()->fetchSignatureSecret($normalizedDeveloperToken);

            return [
                'message' => trans('admin/setting.developer_token_save_success'),
                'data'    => [
                    'developer_token_saved'         => true,
                    'signature_secret_auto_fetched' => true,
                    'secret_length'                 => strlen($secret),
                    'secret_preview'                => $this->buildSecretPreview($secret),
                ],
            ];
        } catch (Exception $e) {
            return [
                'message' => trans('admin/setting.developer_token_save_partial'),
                'data'    => [
                    'developer_token_saved'         => true,
                    'signature_secret_auto_fetched' => false,
                    'signature_secret_error'        => $e->getMessage(),
                ],
            ];
        }
    }

    protected function normalizeDeveloperToken(string $developerToken): string
    {
        $normalized = preg_replace('/\s+/u', '', trim($developerToken));

        return is_string($normalized) ? $normalized : '';
    }

    protected function makeApiTokenService(): ApiTokenService
    {
        return new ApiTokenService;
    }

    protected function buildSecretPreview(string $secret): string
    {
        if (strlen($secret) <= 16) {
            return $secret;
        }

        return substr($secret, 0, 8) . '...' . substr($secret, -6);
    }
}
