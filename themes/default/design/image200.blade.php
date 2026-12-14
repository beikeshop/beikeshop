<section class="module-item {{ $design ? 'module-item-design' : ''}}" id="module-{{ $module_id }}">
  <div class="module-image-banner banner-magnify-hover module-info  ">
    <div class="{{ $content['module_size'] ?? 'container-fluid' }}">
      <div class="row g-3 g-lg-4">
        @foreach ($content['images'] as $item)
        <div class="col-12 col-md-6 mb-2 mb-xl-0"><a class="image-wrap" href="{{ $item['link']['link'] ?: 'javascript:void(0)' }}"><img src="{{ $item['image'] }}" @include('design._responsive_image', ['image' => $item, 'sizes' => design_image_sizes($content['module_size'] ?? 'container-fluid', 2, 1, 768)]) alt="{{ $item['image_alt'] ?? '' }}" class="img-fluid seo-img"></a></div>
        @endforeach
      </div>
    </div>
  </div>
</section>