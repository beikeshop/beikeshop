<?php

namespace Beike\Ai\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Storage;

class CatalogImagePath implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $prefix = 'image/catalog/';
        if (! str_starts_with($value, $prefix)
            || str_contains($value, '\\')
            || preg_match('~(?:^|/)\.{1,2}(?:/|$)|[\x00-\x1f]~', $value)
            || ! preg_match('/\.(?:jpe?g|png|gif|webp)\z/i', $value)
            || ! Storage::disk('catalog')->fileExists(substr($value, strlen($prefix)))) {
            $fail('商品图片必须是文件管理器中已存在的 JPG、PNG、GIF 或 WebP 图片路径。');
        }
    }
}
