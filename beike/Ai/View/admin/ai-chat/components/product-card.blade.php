{{--
  Product Card Component for AI Chat
  用于在 AI 聊天中显示商品信息
--}}

@php
use Beike\Ai\Support\AiImageUrl;

$product = $product ?? [];
$compact = (bool) ($compact ?? false);
$productId = $product['id'] ?? 0;
$name = $product['name'] ?? ($product['description']['name'] ?? '未命名商品');
$price = $product['price'] ?? '0.00';
$stock = $product['quantity'] ?? ($product['stock'] ?? 0);
$status = ($product['active'] ?? false) ? '在售' : '下架';
$statusClass = ($product['active'] ?? false) ? 'status-active' : 'status-inactive';
$sku = $product['sku'] ?? ($product['master_sku']['sku'] ?? '-');
$brand = is_array($product['brand'] ?? null) ? ($product['brand']['name'] ?? '') : ($product['brand'] ?? '');
$specType = (string) ($product['spec_type'] ?? '');
$specTypeLabel = trim((string) ($product['spec_type_label'] ?? ''));

$categoryTags = [];
if (is_array($product['categories'] ?? null)) {
    $categoryTags = array_values(array_filter(array_map(
        fn ($name) => trim((string) $name),
        $product['categories']
    )));
} else {
    $categoryText = trim((string) ($product['category'] ?? ''));
    if ($categoryText !== '') {
        $categoryTags = array_values(array_filter(array_map('trim', explode('、', $categoryText))));
    }
}

$maxCategoryTags = 3;
$visibleCategoryTags = array_slice($categoryTags, 0, $maxCategoryTags);
$hiddenCategoryCount = max(0, count($categoryTags) - count($visibleCategoryTags));

$cleanDescription = function ($value) {
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '';
    }
    if (preg_match('/^\s*[\{\[][\s\S]*[\}\]]\s*$/u', $text) && preg_match('/"[^"]+"\s*:/', $text)) {
        return '';
    }
    return $text;
};

$pickFirstUsableImage = function (array $candidates) {
    foreach ($candidates as $candidate) {
        $normalized = AiImageUrl::normalizePath((string) (is_array($candidate) ? ($candidate['src'] ?? '') : $candidate));
        if ($normalized !== '' && ! AiImageUrl::isPlaceholder($normalized)) {
            return $normalized;
        }
    }

    return '';
};

$mainImage = AiImageUrl::normalizePath((string) ($product['main_image'] ?? ''));
$thumbnail = AiImageUrl::normalizePath((string) ($product['thumbnail'] ?? ''));
$singleImage = AiImageUrl::normalizePath((string) ($product['image'] ?? ''));
$images = $product['images'] ?? [];

if ($mainImage === '' || AiImageUrl::isPlaceholder($mainImage)) {
    $mainImage = $pickFirstUsableImage(is_array($images) ? $images : [$images]);
}
if ($mainImage === '' && $singleImage !== '' && ! AiImageUrl::isPlaceholder($singleImage)) {
    $mainImage = $singleImage;
}

if ($thumbnail === '' || AiImageUrl::isPlaceholder($thumbnail)) {
    $thumbnail = $mainImage;
}

$mainImage = $mainImage !== '' ? AiImageUrl::toDisplayUrl(AiImageUrl::resolve($mainImage)) : '';
$thumbnail = $thumbnail !== '' ? AiImageUrl::toDisplayUrl(AiImageUrl::resolve($thumbnail, 100, 100)) : '';

$hasImage = $thumbnail !== '';
$description = $cleanDescription($product['description'] ?? '');

if ($description !== '') {
    $description = preg_replace('/^(?:\s|&nbsp;|<br\s*\/?>|<p>(?:\s|&nbsp;|<br\s*\/?>)*<\/p>)+/iu', '', $description) ?? $description;
    $description = preg_replace('/(?:\s|&nbsp;|<br\s*\/?>|<p>(?:\s|&nbsp;|<br\s*\/?>)*<\/p>)+$/iu', '', $description) ?? $description;
}

$descriptionHtml = $description !== '' ? html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
$descriptionText = '';
$descriptionImages = [];

if ($descriptionHtml !== '') {
    $descriptionSafeHtml = preg_replace('/<\s*(script|style|iframe|object|embed|form|input|button|video|audio|canvas|svg)[^>]*>[\s\S]*?<\s*\/\s*\1\s*>/iu', '', $descriptionHtml) ?? $descriptionHtml;
    $descriptionSafeHtml = preg_replace('/<!--[\s\S]*?-->/', '', $descriptionSafeHtml) ?? $descriptionSafeHtml;

    if (preg_match_all('/<img[^>]+src=["\']?([^"\'>\s]+)["\']?/iu', $descriptionSafeHtml, $imageMatches) && !empty($imageMatches[1])) {
        $seenDescriptionImages = [];
        foreach ($imageMatches[1] as $src) {
            $normalized = AiImageUrl::normalizePath($src);
            if ($normalized === '' || AiImageUrl::isPlaceholder($normalized)) {
                continue;
            }

            // 跳过带 beikeshop 水印的占位图
            if (str_contains(strtolower($normalized), 'beikeshop')) {
                continue;
            }

            $previewUrl = AiImageUrl::toDisplayUrl(AiImageUrl::resolve($normalized));
            if ($previewUrl === '' || isset($seenDescriptionImages[$previewUrl])) {
                continue;
            }

            $seenDescriptionImages[$previewUrl] = true;
            $descriptionImages[] = [
                'thumb'   => AiImageUrl::toDisplayUrl(AiImageUrl::resolve($normalized, 160, 160)),
                'preview' => $previewUrl,
            ];
        }
        $descriptionImages = array_slice($descriptionImages, 0, 6);
    }

    $descriptionText = trim(preg_replace('/\s+/u', ' ', strip_tags($descriptionSafeHtml)) ?? '');
    if ($descriptionText !== '' && mb_strlen($descriptionText) > 120) {
        $descriptionText = mb_substr($descriptionText, 0, 120) . '...';
    }
}

$hasDetails = ($descriptionText !== '' || !empty($descriptionImages));

// 如果主图区域仍然没有图片，尝试从描述中提取第一张图片作为备选
if (empty($thumbnail) && !empty($descriptionImages)) {
    $thumbnail = $descriptionImages[0]['thumb'] ?? '';
    $mainImage = $mainImage ?: ($descriptionImages[0]['preview'] ?? $thumbnail);
    $hasImage = $thumbnail !== '';
}
@endphp

@if ($productId > 0)
<div class="ai-product-card {{ $compact ? 'ai-product-card--compact' : '' }} {{ !$hasImage ? 'ai-product-card--no-image' : '' }}" data-product-id="{{ $productId }}">
    <div class="ai-product-card__inner">
        <div class="ai-product-card__main">
            @if ($hasImage)
                <div class="ai-product-card__image-wrapper">
                    <img
                        src="{{ $thumbnail }}"
                        alt="{{ $name }}"
                        class="ai-product-card__image ai-product-card__zoomable"
                        data-preview-src="{{ $mainImage ?: $thumbnail }}"
                        loading="lazy"
                        @if (AiImageUrl::needsNoReferrer($thumbnail) || AiImageUrl::needsNoReferrer($mainImage)) referrerpolicy="no-referrer" @endif
                    >
                </div>
            @endif

            <div class="ai-product-card__content">
                <div class="ai-product-card__title-row">
                    <h4 class="ai-product-card__title" title="{{ $name }}">{{ $name }}</h4>
                    <span class="ai-product-card__status {{ $statusClass }}">{{ $status }}</span>
                </div>

                <div class="ai-product-card__tags">
                    <span class="ai-product-card__tag ai-product-card__tag--sku" title="{{ $sku }}">{{ $sku }}</span>
                    <span class="ai-product-card__tag ai-product-card__tag--stock">库存 {{ $stock }}</span>
                    @if ($specTypeLabel)
                        <span class="ai-product-card__tag ai-product-card__tag--spec ai-product-card__tag--spec-{{ $specType }}">{{ $specTypeLabel }}</span>
                    @endif
                    @if ($brand)
                        <span class="ai-product-card__tag ai-product-card__tag--brand" title="{{ $brand }}">{{ $brand }}</span>
                    @endif
                    @foreach ($visibleCategoryTags as $categoryName)
                        <span class="ai-product-card__tag ai-product-card__tag--category" title="{{ $categoryName }}">
                            {{ $categoryName }}
                        </span>
                    @endforeach
                    @if ($hiddenCategoryCount > 0)
                        <span class="ai-product-card__tag ai-product-card__tag--category-more" title="{{ implode('、', array_slice($categoryTags, $maxCategoryTags)) }}">
                            +{{ $hiddenCategoryCount }}
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="ai-product-card__price-bar">
        <div class="ai-product-card__price">
            <span class="ai-product-card__price-symbol">¥</span>
            <span class="ai-product-card__price-value">{{ $price }}</span>
        </div>
        <a href="{{ admin_route('products.edit', ['product' => $productId]) }}" target="_blank" class="ai-product-card__edit-btn" role="button">
            编辑
        </a>
    </div>

    @if ($hasDetails && ! $compact)
        <div class="ai-product-card__details">
            <div class="ai-product-card__details-header">图文详情</div>

            @if (!empty($descriptionImages))
                <div class="ai-product-card__details-gallery">
                    @foreach ($descriptionImages as $imageItem)
                        <img
                            src="{{ $imageItem['thumb'] ?? '' }}"
                            alt="{{ $name }} 详情图"
                            class="ai-product-card__zoomable"
                            data-preview-src="{{ $imageItem['preview'] ?? ($imageItem['thumb'] ?? '') }}"
                            loading="lazy"
                            @if (AiImageUrl::needsNoReferrer($imageItem['thumb'] ?? '') || AiImageUrl::needsNoReferrer($imageItem['preview'] ?? '')) referrerpolicy="no-referrer" @endif
                        >
                    @endforeach
                </div>
            @endif

            @if ($descriptionText !== '')
                <p class="ai-product-card__details-text">{{ $descriptionText }}</p>
            @endif

            <p class="ai-product-card__details-footer">完整图文请点击「编辑」查看</p>
        </div>
    @endif
</div>
@endif
