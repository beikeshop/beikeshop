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

        // 1688/淘宝导入的图片地址可能省略协议。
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

            return $image;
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
