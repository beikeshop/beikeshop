<?php

namespace Beike\Shop\Http\Controllers\Ucp\Mcp;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class McpDiscoveryController extends Controller
{
    public function show(): JsonResponse
    {
        $baseUrl = rtrim(url('/'), '/');

        return response()->json([
            'mcp' => [
                'version' => '2025-06-18',
                'server'  => [
                    'name'        => 'gd_ucp_bridge_catalog_tools',
                    'description' => 'Read-only catalog tools for product search, category, price filter, and stock lookup.',
                    'transport'   => 'http',
                    'endpoint'    => $baseUrl . '/mcp',
                    'auth'        => [
                        'type'         => 'oauth2',
                        'grant_type'   => 'client_credentials',
                        'token_url'    => $baseUrl . '/oauth/token',
                        'header'       => 'Authorization',
                        'token_format' => 'Bearer {access_token}',
                    ],
                ],
            ],
        ]);
    }
}
