@if (!empty($image['image_srcset']))
srcset="{{ $image['image_srcset'] }}" sizes="{{ $sizes }}"
@endif
