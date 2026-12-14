<?php

namespace Beike\Shop\Http\Middleware;

use Beike\Services\UcpOAuthService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VerifyUcpAccessToken
{
    public function __construct(private readonly UcpOAuthService $oauthService) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $enabled = (int) system_setting('base.ucp_oauth_enabled', 1) === 1;
        if (! $enabled) {
            return $next($request);
        }

        $authHeader = (string) $request->header('Authorization', '');
        if (! preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
            return $this->unauthorized('Missing bearer token');
        }

        $token = trim((string) ($matches[1] ?? ''));
        if ($token === '') {
            return $this->unauthorized('Missing bearer token');
        }

        if (! $this->oauthService->verifyAccessToken($token)) {
            return $this->forbidden('Invalid or expired access token');
        }

        return $next($request);
    }

    private function unauthorized(string $message): JsonResponse
    {
        return response()->json([
            'error' => [
                'code'    => 'UNAUTHORIZED',
                'message' => $message,
            ],
        ], 401);
    }

    private function forbidden(string $message): JsonResponse
    {
        return response()->json([
            'error' => [
                'code'    => 'FORBIDDEN',
                'message' => $message,
            ],
        ], 403);
    }
}
