<div class="product-wrap {{ request('style_list') ?? '' }} {{ $style_list ?? '' }}">
  <div class="image">
    @hook('product_list.item.image.tag')

    <a href="{{ $product['url'] }}">
      @hookwrapper('product_list.item.image')
      <img
        data-sizes="auto"
        @if (!empty($product['images_srcset'][0]))
        data-srcset="{{ $product['images_srcset'][0] }}"
        style="width: 100%; aspect-ratio: {{ system_setting('base.product_image_origin_width', 800) }} / {{ system_setting('base.product_image_origin_height', 800) }}; object-fit: contain"
        @endif
        data-src="{{ $product['images'][0] ?? image_resize('', 500, 500) }}"
        src="{{ image_resize('', 500, 500) }}"
        alt="{{ $product['name'] }}"
        class="img-fluid image-before lazyload">
        @if (count($product['images']) > 1)
        <picture>
        <source media="(min-width: 768px) and (hover: hover) and (pointer: fine)"
          data-srcset="{{ ($product['images_srcset'][1] ?? '') ?: ($product['images'][1] ?? image_resize('', 500, 500)) }}">
        <img
        data-sizes="auto"
        @if (!empty($product['images_srcset'][1]))
        style="width: 100%; aspect-ratio: {{ system_setting('base.product_image_origin_width', 800) }} / {{ system_setting('base.product_image_origin_height', 800) }}; object-fit: contain"
        @endif
        width="600"
        height="600"
        data-src="{{ image_resize('', 500, 500) }}"
        src="{{ image_resize('', 500, 500) }}"
        alt="{{ $product['name'] }}"
        class="img-fluid image-after lazyload">
        </picture>
        @endif
      @endhookwrapper
    </a>
    @if (!request('style_list') || request('style_list') == 'grid' || ($style_list ?? '' == 'grid'))
      <div class="button-wrap">
        @hookwrapper('shared.product.btn.add_cart')
        <button
          class="btn btn-dark text-light btn-add-cart"
          product-id="{{ $product['sku_id'] }}"
          product-price="{{ $product['price'] }}"
          onclick="bk.addCart({sku_id: '{{ $product['sku_id'] }}'}, this)">
          <i class="bi bi-cart"></i>
          {{ __('shop/products.add_to_cart') }}
        </button>
        @endhookwrapper
        @hookwrapper('shared.product.btn.quick_view')
        <button
          class="btn btn-dark text-light btn-quick-view"
          product-id="{{ $product['sku_id'] }}"
          product-price="{{ $product['price'] }}"
          data-bs-toggle="tooltip"
          data-bs-placement="top"
          title="{{ __('common.quick_view') }}"
          onclick="bk.productQuickView({{ $product['id'] }})">
          <i class="bi bi-eye"></i>
        </button>
        @endhookwrapper
        @hookwrapper('shared.product.btn.add_to_favorites')
        <button
          class="btn btn-dark text-light btn-wishlist"
          product-id="{{ $product['sku_id'] }}"
          product-price="{{ $product['price'] }}"
          data-bs-toggle="tooltip"
          data-bs-placement="top"
          title="{{ __('shop/products.add_to_favorites') }}"
          data-in-wishlist="{{ $product['in_wishlist'] }}"
          onclick="bk.addWishlist('{{ $product['id'] }}', this)">
          <i class="bi bi-heart{{ $product['in_wishlist'] ? '-fill' : '' }}"></i>
        </button>
        @endhookwrapper
      </div>
    @endif
  </div>
  <div class="product-bottom-info">
    @hook('product_list.item.name.before')
    <div class="product-name">{{ $product['name_format'] }}</div>

    @hookwrapper('product_list.item.price')
    @if ((system_setting('base.show_price_after_login') and current_customer()) or !system_setting('base.show_price_after_login'))
      <div class="product-price" product-id="{{ $product['sku_id'] }}">
        <span class="price-new">{{ $product['price_format'] }}</span>
        @if ($product['price'] != $product['origin_price'] && $product['origin_price'] > 0)
          <span class="price-old">{{ $product['origin_price_format'] }}</span>
        @endif
      </div>
    @else
      <div class="product-price" product-id="{{ $product['sku_id'] }}">
        <div class="text-dark fs-6">{{ __('common.before') }} <a class="price-new fs-6 login-before-show-price" href="javascript:void(0);">{{ __('common.login') }}</a> {{ __('common.show_price') }}</div>
      </div>
    @endif
    @endhookwrapper

    @if (request('style_list') == 'list' || ($style_list ?? '' == 'list'))
      <div class="button-wrap mt-3">
        <button
          class="btn btn-dark text-light"
          onclick="bk.addCart({sku_id: '{{ $product['sku_id'] }}'}, this)">
          <i class="bi bi-cart"></i>
          {{ __('shop/products.add_to_cart') }}
        </button>
      </div>

      <div class="mt-2 quick-view-wish">
        <button
          class="btn btn-link p-0 btn-quick-view text-secondary"
          product-id="{{ $product['sku_id'] }}"
          product-price="{{ $product['price'] }}"
          onclick="bk.productQuickView({{ $product['id'] }})">
          <i class="bi bi-eye"></i>
          {{ __('common.quick_view') }}
        </button>
        <br>
        <button class="btn btn-link p-0 mt-1 text-secondary btn-wishlist" data-in-wishlist="{{ $product['in_wishlist'] }}" onclick="bk.addWishlist('{{ $product['id'] }}', this)">
          <i class="bi bi-heart{{ $product['in_wishlist'] ? '-fill' : '' }} me-1"></i> {{ __('shop/products.add_to_favorites') }}
        </button>
      </div>
    @endif
  </div>

  @hook('product_list.item.after')
</div>
