<?php

namespace Beike\Ai\Support;

class AiImageUrl
{
    private const CDN_PREFIX = 'https://img.alicdn.com/';

    public static function normalizePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }

        // 1688/淘宝导入常见 //img.alicdn.com/...，需规范为 https 才能走代理或外链逻辑
        if (str_starts_with($path, '//')) {
            $path = 'https:' . $path;
        }

        $doublePrefix = self::CDN_PREFIX . self::CDN_PREFIX;
        if (str_starts_with($path, $doublePrefix)) {
            $path = substr($path, strlen(self::CDN_PREFIX));
        }

        return $path;
    }

    public static function isPlaceholder(string $path): bool
    {
        $value = strtolower(self::normalizePath($path));
        if ($value === '') {
            return true;
        }

        return str_contains($value, 'placeholder')
            || str_contains($value, 'no-image')
            || str_contains($value, 'noimage')
            || preg_match('#(?:^|/)image/(?:placeholder|default|empty)(?:[./?]|$)#', $value) === 1;
    }

    public static function resolve(string $image, ?int $width = null, ?int $height = null): string
    {
        $image = self::normalizePath($image);
        if ($image === '') {
            return '';
        }

        if (str_starts_with($image, '/')) {
            return $image;
        }

        if (self::isHttpUrl($image)) {
            $path = parse_url($image, PHP_URL_PATH) ?: '';
            if ($path !== '' && (str_starts_with($path, '/image/') || str_starts_with($path, '/cache/'))) {
                $query = parse_url($image, PHP_URL_QUERY);

                return $path . ($query !== null && $query !== '' ? '?' . $query : '');
            }

            return self::resolveExternalHttpUrl($image);
        }

        $url = ($width !== null && $height !== null && $width > 0 && $height > 0)
            ? image_resize($image, $width, $height)
            : image_origin($image);

        return self::toRelativeUrl($url);
    }

    /**
     * 外链图片是否应加 referrerpolicy="no-referrer"（绕过 img.alicdn.com 等防盗链）。
     */
    public static function needsNoReferrer(string $url): bool
    {
        $url = self::normalizePath($url);
        if ($url === '' || ! self::isHttpUrl($url)) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if ($host === '' || str_starts_with($host, 'gview.')) {
            return false;
        }

        return str_contains($host, 'alicdn.com')
            || str_contains($host, 'tbcdn.cn')
            || str_contains($host, '1688.com')
            || str_contains($host, 'alibaba.com');
    }

    /**
     * 解析外链展示地址：优先浏览器直连；仅当环境可安全拉取时才走同源代理。
     */
    private static function resolveExternalHttpUrl(string $image): string
    {
        if (self::shouldProxyExternalUrl($image) && self::canServerFetchExternalImages()) {
            return self::proxyExternal($image);
        }

        return $image;
    }

    /**
     * img.alicdn.com 等在后台域名下会被防盗链；gview 子域通常可直连。
     */
    private static function shouldProxyExternalUrl(string $image): bool
    {
        $host = strtolower((string) parse_url($image, PHP_URL_HOST));

        if ($host === '' || str_starts_with($host, 'gview.')) {
            return false;
        }

        return str_contains($host, 'alicdn.com')
            || str_contains($host, 'tbcdn.cn');
    }

    /**
     * 当前 PHP/cURL 能否拉取 img.alicdn.com（OpenSSL 3.2 部分环境会 bad decompression）。
     */
    public static function canServerFetchExternalImages(): bool
    {
        static $canFetch = null;

        if ($canFetch !== null) {
            return $canFetch;
        }

        if (! function_exists('curl_init')) {
            $canFetch = false;

            return $canFetch;
        }

        $probeUrl = 'https://img.alicdn.com/favicon.ico';
        $ch       = curl_init($probeUrl);
        curl_setopt_array($ch, [
            \CURLOPT_NOBODY         => true,
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_TIMEOUT        => 5,
            \CURLOPT_HTTP_VERSION   => \CURL_HTTP_VERSION_1_1,
            \CURLOPT_ENCODING       => '',
        ]);
        curl_exec($ch);
        $canFetch = curl_errno($ch) === 0 && curl_getinfo($ch, \CURLINFO_HTTP_CODE) > 0;
        curl_close($ch);

        return $canFetch;
    }

    /**
     * 同源图片代理地址。
     */
    public static function proxyExternal(string $url): string
    {
        $url = self::normalizePath($url);
        if ($url === '' || ! self::isHttpUrl($url)) {
            return '';
        }

        $proxy = '/api/image-proxy?url=' . rawurlencode($url);

        return function_exists('url') ? url($proxy) : $proxy;
    }

    /**
     * 供 Blade / HTML 输出的可访问地址（相对路径转绝对 URL）。
     */
    public static function toDisplayUrl(string $resolved): string
    {
        $resolved = trim($resolved);
        if ($resolved === '') {
            return '';
        }

        if (self::isHttpUrl($resolved)) {
            return $resolved;
        }

        if (str_starts_with($resolved, '/')) {
            return function_exists('url') ? url($resolved) : $resolved;
        }

        return function_exists('url') ? url('/' . ltrim($resolved, '/')) : $resolved;
    }

    private static function toRelativeUrl(string $url): string
    {
        if ($url === '') {
            return '';
        }

        if (str_starts_with($url, '/')) {
            return $url;
        }

        if (self::isHttpUrl($url)) {
            $path  = parse_url($url, PHP_URL_PATH) ?: '';
            $query = parse_url($url, PHP_URL_QUERY);

            return $path . ($query !== null && $query !== '' ? '?' . $query : '');
        }

        return '/' . ltrim(str_replace('\\', '/', $url), '/');
    }

    private static function isHttpUrl(string $value): bool
    {
        return str_starts_with($value, 'http://') || str_starts_with($value, 'https://');
    }
}
