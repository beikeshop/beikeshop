<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ImageProxyController extends Controller
{
    public function index(Request $request)
    {
        $url = trim((string) $request->query('url', ''));

        if ($url === '') {
            return response()->json(['error' => 'URL参数为空'], 400);
        }

        if (str_starts_with($url, '//')) {
            $url = 'https:' . $url;
        }

        if (! $this->isAllowedImageUrl($url)) {
            return response()->json(['error' => 'URL不合法'], 400);
        }

        try {
            $response = $this->httpClient($url)->get($url);

            if (! $response->successful()) {
                return redirect()->away($url);
            }

            $contentType = $response->header('Content-Type', 'image/jpeg');

            return response($response->body())
                ->header('Content-Type', $contentType)
                ->header('Cache-Control', 'public, max-age=86400');
        } catch (\Throwable $e) {
            // OpenSSL/cURL 拉取失败时让浏览器直连原图（常见于 img.alicdn.com）
            return redirect()->away($url);
        }
    }

    private function isAllowedImageUrl(string $url): bool
    {
        if (! filter_var($url, \FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }

    /**
     * @return array<string, string>
     */
    private function proxyHeaders(string $url): array
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        $headers = [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Accept'     => 'image/avif,image/webp,image/apng,image/*,*/*;q=0.8',
        ];

        if ($host !== '' && (
            str_contains($host, 'alicdn.com')
            || str_contains($host, 'tbcdn.cn')
            || str_contains($host, '1688.com')
            || str_contains($host, 'alibaba.com')
        )) {
            $headers['Referer'] = 'https://www.taobao.com/';
        }

        return $headers;
    }

    private function httpClient(string $url): \Illuminate\Http\Client\PendingRequest
    {
        $options = [
            'curl' => [
                \CURLOPT_HTTP_VERSION => \CURL_HTTP_VERSION_1_1,
                // 避免 OpenSSL 3.x 与部分 CDN 的压缩协商导致 error:0A00006B bad decompression
                \CURLOPT_ENCODING       => '',
                \CURLOPT_SSLVERSION     => \CURL_SSLVERSION_TLSv1_2,
            ],
        ];

        return Http::withHeaders($this->proxyHeaders($url))
            ->withOptions($options)
            ->timeout(15);
    }
}
