<?php

namespace Beike\Shop\Http\Controllers\Ucp;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class UcpSchemaController extends Controller
{
    public function catalog(): JsonResponse
    {
        $schemaPath = base_path('plugins/GdUcpBridge/Schema/catalog.openapi.json');
        $content    = @file_get_contents($schemaPath);
        $schema     = $content ? json_decode($content, true) : null;

        if (! is_array($schema)) {
            return response()->json(['error' => 'Invalid catalog schema file'], 500);
        }

        $baseUrl = rtrim(url('/'), '/');
        data_set($schema, 'servers.0.url', $baseUrl . '/ucp/catalog');

        return response()->json($schema);
    }
}
