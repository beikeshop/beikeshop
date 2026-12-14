<?php

namespace Beike\Shop\Http\Controllers\Ucp;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class UcpDiscoveryController extends Controller
{
    public function show(): JsonResponse
    {
        $baseUrl = rtrim(url('/'), '/');

        return response()->json([
            'ucp' => [
                'version'  => '2026-04-08',
                'security' => [
                    'schemes' => [[
                        'type'   => 'http',
                        'scheme' => 'bearer',
                    ]],
                ],
                'services' => [
                    'dev.ucp.shopping' => [[
                        'version'   => '2026-04-08',
                        'transport' => 'rest',
                        'endpoint'  => $baseUrl . '/ucp/catalog',
                        'schema'    => $baseUrl . '/ucp/schema/catalog.json',
                        'auth'      => [
                            'type'         => 'oauth2',
                            'grant_type'   => 'client_credentials',
                            'token_url'    => $baseUrl . '/oauth/token',
                            'header'       => 'Authorization',
                            'token_format' => 'Bearer {access_token}',
                        ],
                    ]],
                ],
            ],
        ]);
    }
}
