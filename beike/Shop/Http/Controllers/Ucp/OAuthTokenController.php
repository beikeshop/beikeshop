<?php

namespace Beike\Shop\Http\Controllers\Ucp;

use App\Http\Controllers\Controller;
use Beike\Services\UcpOAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OAuthTokenController extends Controller
{
    public function __construct(private readonly UcpOAuthService $oauthService) {}

    public function issue(Request $request): JsonResponse
    {
        $grantType = (string) $request->input('grant_type', '');
        if ($grantType !== 'client_credentials') {
            return response()->json([
                'error'             => 'unsupported_grant_type',
                'error_description' => 'Only client_credentials is supported',
            ], 400);
        }

        $clientId     = (string) $request->input('client_id', '');
        $clientSecret = (string) $request->input('client_secret', '');

        if ($clientId === '' || $clientSecret === '') {
            return response()->json([
                'error'             => 'invalid_client',
                'error_description' => 'Missing client_id or client_secret',
            ], 401);
        }

        $token = $this->oauthService->issueAccessToken($clientId, $clientSecret);
        if (! $token) {
            return response()->json([
                'error'             => 'invalid_client',
                'error_description' => 'Invalid client credentials',
            ], 401);
        }

        return response()->json($token);
    }
}
