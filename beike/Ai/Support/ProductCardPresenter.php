<?php

namespace Beike\Ai\Support;

use Beike\Models\Product;

class ProductCardPresenter
{
    private const CDN_PREFIX = 'https://img.alicdn.com/';

    public static function format(mixed $product): array
    {
        if (is_array($product)) {
            return $product;
        }

        if (! $product instanceof Product) {
            return [];
        }

        $locale = AiAdminLocale::resolve();
        $product->loadMissing(['descriptions', 'masterSku', 'brand', 'categories.descriptions']);

        $masterSku                        = $product->masterSku;
        $name                             = self::resolveProductName($product, $locale);
        $descriptionContent               = self::resolveProductDescription($product, $locale, $name);
        [$mainImage, $thumbnail, $images] = self::resolveImages($product);

        $spec       = self::resolveSpecType($product);
        $categories = self::resolveCategoryList($product, $locale);

        return [
            'id'               => (int) $product->id,
            'name'             => $name,
            'description'      => $descriptionContent,
            'price'            => number_format((float) ($masterSku->price ?? 0), 2, '.', ''),
            'quantity'         => (int) ($masterSku->quantity ?? 0),
            'active'           => (bool) $product->active,
            'sku'              => (string) ($masterSku->sku ?? $masterSku->model ?? '-'),
            'images'           => $images,
            'main_image'       => $mainImage,
            'thumbnail'        => $thumbnail,
            'brand'            => [
                'name' => (string) ($product->brand->name ?? ''),
            ],
            'categories'       => $categories,
            'category'         => self::summarizeCategories($categories),
            'spec_type'        => $spec['spec_type'],
            'spec_type_label'  => $spec['spec_type_label'],
            'locale'           => $locale,
        ];
    }

    public static function formatListItem(mixed $item): array
    {
        if ($item instanceof Product) {
            return self::format($item);
        }

        if (! is_array($item)) {
            return [];
        }

        $product = Product::query()
            ->with(['descriptions', 'masterSku', 'brand', 'categories.descriptions', 'skus'])
            ->find($item['id'] ?? 0);

        if ($product) {
            return self::format($product);
        }

        return self::formatFromArray($item);
    }

    /**
     * @return array{spec_type: string, spec_type_label: string}
     */
    public static function resolveSpecType(Product $product): array
    {
        $variables = $product->variables ?? [];
        $isMulti   = is_array($variables) && $variables !== [];

        return [
            'spec_type'       => $isMulti ? 'multi' : 'single',
            'spec_type_label' => $isMulti ? '多规格' : '单规格',
        ];
    }

    private static function formatFromArray(array $product): array
    {
        $locale     = AiAdminLocale::resolve();
        $masterSku  = self::resolveMasterSkuFromArray($product);
        $images     = array_values(array_filter($product['images'] ?? []));
        $firstImage = '';

        foreach ($images as $image) {
            $normalized = AiImageUrl::normalizePath((string) $image);
            if ($normalized !== '' && ! AiImageUrl::isPlaceholder($normalized)) {
                $firstImage = $normalized;

                break;
            }
        }

        $variables  = $product['variables'] ?? [];
        $isMulti    = is_array($variables) && $variables !== [];
        $categories = self::resolveCategoriesFromArray($product);

        return [
            'id'              => (int) ($product['id'] ?? 0),
            'name'            => (string) ($product['name'] ?? ''),
            'description'     => (string) ($product['content'] ?? $product['description'] ?? ''),
            'price'           => number_format((float) ($masterSku['price'] ?? $product['price'] ?? 0), 2, '.', ''),
            'quantity'        => (int) ($masterSku['quantity'] ?? $product['quantity'] ?? 0),
            'active'          => (bool) ($product['active'] ?? false),
            'sku'             => (string) ($masterSku['sku'] ?? $product['sku'] ?? '-'),
            'images'          => $images,
            'main_image'      => AiImageUrl::resolve($firstImage),
            'thumbnail'       => AiImageUrl::resolve($firstImage, 100, 100),
            'brand'           => [
                'name' => (string) ($product['brand']['name'] ?? $product['brand'] ?? ''),
            ],
            'categories'      => $categories,
            'category'        => self::summarizeCategories($categories),
            'spec_type'       => $isMulti ? 'multi' : 'single',
            'spec_type_label' => $isMulti ? '多规格' : '单规格',
            'locale'          => $locale,
        ];
    }

    private static function resolveProductName(Product $product, string $locale): string
    {
        $name = AiAdminLocale::pickLocalizedRow($product->descriptions, $locale, 'name');
        if ($name !== '') {
            return $name;
        }

        $fallback = trim((string) ($product->getAttribute('name') ?? ''));
        if ($fallback !== '') {
            return $fallback;
        }

        return '未命名商品';
    }

    private static function resolveProductDescription(Product $product, string $locale, string $name): string
    {
        $content = AiAdminLocale::pickLocalizedRow($product->descriptions, $locale, 'content');
        $content = trim($content);

        if ($content === '' || $content === trim($name)) {
            return '';
        }

        return $content;
    }

    /**
     * @return list<string>
     */
    public static function resolveCategoryList(Product $product, string $locale): array
    {
        return $product->categories
            ->map(function ($category) use ($locale) {
                $category->loadMissing('descriptions');

                return AiAdminLocale::pickLocalizedRow($category->descriptions, $locale, 'name');
            })
            ->filter(fn (string $name) => $name !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param list<string> $names
     */
    public static function summarizeCategories(array $names, int $limit = 2): string
    {
        $names = array_values(array_filter(array_map('trim', $names)));
        if ($names === []) {
            return '';
        }

        if (count($names) <= $limit) {
            return implode('、', $names);
        }

        return implode('、', array_slice($names, 0, $limit)) . ' 等' . count($names) . '个';
    }

    /**
     * 解析商品描述 HTML，提取可展示的文本摘要与图片列表（过滤 style/script 等装饰性标签）。
     *
     * @return array{text: string, images: list<array{thumb: string, preview: string}>, has_content: bool}
     */
    public static function parseDescriptionHtml(string $raw, int $textLimit = 120, int $imageLimit = 6): array
    {
        $description = trim($raw);
        if ($description === '') {
            return ['text' => '', 'images' => [], 'has_content' => false];
        }

        if (preg_match('/^\s*[\{\[][\s\S]*[\}\]]\s*$/u', $description) && preg_match('/"[^"]+"\s*:/', $description)) {
            return ['text' => '', 'images' => [], 'has_content' => false];
        }

        $description = preg_replace('/^(?:\s|&nbsp;|<br\s*\/?>|<p>(?:\s|&nbsp;|<br\s*\/?>)*<\/p>)+/iu', '', $description) ?? $description;
        $description = preg_replace('/(?:\s|&nbsp;|<br\s*\/?>|<p>(?:\s|&nbsp;|<br\s*\/?>)*<\/p>)+$/iu', '', $description) ?? $description;

        $html     = html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $safeHtml = preg_replace('/<\s*(script|style|iframe|object|embed|form|input|button|video|audio|canvas|svg)[^>]*>[\s\S]*?<\s*\/\s*\1\s*>/iu', '', $html) ?? $html;
        $safeHtml = preg_replace('/<!--[\s\S]*?-->/', '', $safeHtml)                                                                                            ?? $safeHtml;

        $images = [];
        if (preg_match_all('/<img[^>]+src=["\']?([^"\'>\s]+)["\']?/iu', $safeHtml, $imageMatches) && ! empty($imageMatches[1])) {
            $seen = [];
            foreach ($imageMatches[1] as $src) {
                $normalized = AiImageUrl::normalizePath($src);
                if ($normalized === '' || AiImageUrl::isPlaceholder($normalized)) {
                    continue;
                }

                if (str_contains(strtolower($normalized), 'beikeshop')) {
                    continue;
                }

                $previewUrl = AiImageUrl::resolve($normalized);
                if ($previewUrl === '' || isset($seen[$previewUrl])) {
                    continue;
                }

                $seen[$previewUrl] = true;
                $images[]          = [
                    'thumb'   => AiImageUrl::resolve($normalized, 160, 160),
                    'preview' => $previewUrl,
                ];
            }
            $images = array_slice($images, 0, $imageLimit);
        }

        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($safeHtml)) ?? '');
        if ($text !== '' && mb_strlen($text) > $textLimit) {
            $text = mb_substr($text, 0, $textLimit) . '...';
        }

        return [
            'text'        => $text,
            'images'      => $images,
            'has_content' => ($text !== '' || $images !== []),
        ];
    }

    /**
     * 渲染「描述」单字段查询的 HTML（图文预览，不暴露原始 HTML/CSS）。
     */
    public static function renderDescriptionFieldHtml(string $raw, int $productId = 0): string
    {
        $parsed = self::parseDescriptionHtml($raw);

        $html = '<div class="ai-product-field ai-product-field--description">';
        $html .= '<div class="ai-product-field__label">';
        $html .= '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M14 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h12zM2 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2H2z"/></svg>';
        $html .= '<span>描述</span>';
        $html .= '</div>';
        $html .= '<div class="ai-product-field__body">';

        if (! $parsed['has_content']) {
            $html .= '<p class="ai-product-field__empty">暂无描述</p>';
        } else {
            if ($parsed['images'] !== []) {
                $html .= '<div class="ai-product-field__gallery">';
                foreach ($parsed['images'] as $image) {
                    $thumb          = htmlspecialchars(AiImageUrl::toDisplayUrl((string) ($image['thumb'] ?? '')), ENT_QUOTES, 'UTF-8');
                    $preview        = htmlspecialchars(AiImageUrl::toDisplayUrl((string) ($image['preview'] ?? '')), ENT_QUOTES, 'UTF-8');
                    $referrerPolicy = AiImageUrl::needsNoReferrer($thumb) || AiImageUrl::needsNoReferrer($preview)
                        ? ' referrerpolicy="no-referrer"'
                        : '';
                    $html .= '<img src="' . $thumb . '" alt="描述图" class="ai-product-card__zoomable" data-preview-src="' . $preview . '" loading="lazy"' . $referrerPolicy . '>';
                }
                $html .= '</div>';
            }

            if ($parsed['text'] !== '') {
                $html .= '<p class="ai-product-field__text">' . htmlspecialchars($parsed['text'], ENT_QUOTES, 'UTF-8') . '</p>';
            } elseif ($parsed['images'] !== []) {
                $html .= '<p class="ai-product-field__text ai-product-field__text--muted">该商品描述以图文为主</p>';
            }
        }

        if ($productId > 0 && function_exists('admin_route')) {
            try {
                $editUrl = admin_route('products.edit', ['product' => $productId]);
                $html .= '<p class="ai-product-field__hint">完整图文请<a href="' . htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer">点击编辑</a>查看</p>';
            } catch (\Throwable) {
                $html .= '<p class="ai-product-field__hint">完整图文请点击「编辑」查看</p>';
            }
        } else {
            $html .= '<p class="ai-product-field__hint">完整图文请点击「编辑」查看</p>';
        }

        $html .= '</div></div>';

        return $html;
    }

    /**
     * @return list<string>
     */
    private static function resolveCategoriesFromArray(array $product): array
    {
        if (is_array($product['categories'] ?? null)) {
            return array_values(array_filter(array_map(
                fn ($name) => trim((string) $name),
                $product['categories']
            )));
        }

        $category = trim((string) ($product['category'] ?? ''));
        if ($category === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode('、', $category))));
    }

    /**
     * @return array{0: string, 1: string, 2: array<int, string>}
     */
    private static function resolveImages(Product $product): array
    {
        $rawImages    = $product->images ?? [];
        $primaryImage = $product->image  ?? '';
        if ($primaryImage !== '') {
            $rawImages = is_array($rawImages) ? array_merge([$primaryImage], $rawImages) : [$primaryImage, $rawImages];
        }

        $images     = self::normalizeImages($rawImages);
        $firstImage = self::pickFirstDisplayImage($images);

        if ($firstImage === '') {
            return ['', '', $images];
        }

        return [
            AiImageUrl::resolve($firstImage),
            AiImageUrl::resolve($firstImage, 100, 100),
            $images,
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function normalizeImages(mixed $images): array
    {
        $list   = is_array($images) ? $images : [$images];
        $result = [];

        foreach ($list as $item) {
            $normalized = self::normalizeImagePath($item);
            if ($normalized !== '') {
                $result[] = $normalized;
            }
        }

        return array_values(array_unique($result));
    }

    private static function normalizeImagePath(mixed $value): string
    {
        $path = trim((string) (is_array($value) ? ($value['src'] ?? '') : $value));
        if ($path === '') {
            return '';
        }

        $doublePrefix = self::CDN_PREFIX . self::CDN_PREFIX;
        if (str_starts_with($path, $doublePrefix)) {
            $path = substr($path, strlen(self::CDN_PREFIX));
        }

        return $path;
    }

    /**
     * @param array<int, string> $images
     */
    private static function pickFirstDisplayImage(array $images): string
    {
        foreach ($images as $image) {
            $normalized = self::normalizeImagePath($image);
            if ($normalized === '' || AiImageUrl::isPlaceholder($normalized)) {
                continue;
            }

            return $normalized;
        }

        return '';
    }

    private static function resolveMasterSkuFromArray(array $product): array
    {
        $masterSku = $product['master_sku'] ?? null;
        if (is_array($masterSku)) {
            return $masterSku;
        }

        foreach ($product['skus'] ?? [] as $sku) {
            if (($sku['is_default'] ?? false) && is_array($sku)) {
                return $sku;
            }
        }

        return [];
    }
}
