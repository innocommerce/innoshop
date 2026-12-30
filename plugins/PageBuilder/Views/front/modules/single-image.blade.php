@php
  $hasImages = !empty($content['images']) && ($content['images_count'] ?? 0) > 0;
  // 效果档位（批次 4）：hover 经 pb_effect_attrs 白名单发射（脏值/空值 = 零属性、
  // 零 class、零 DOM 变化）；layout 仅 columns 一档，空串维持堆叠现状。
  $pbSiHoverAttrs = pb_effect_attrs(['hover' => $content['hover'] ?? '']);
  $pbSiLayout     = ($content['layout'] ?? '') === 'columns' ? 'columns' : '';
@endphp

@if ($hasImages || request('design'))
  <section class="module-line">
    <div class="module-single-image">
      <div class="{{ $content['width_class'] ?? pb_get_width_class($content['width'] ?? 'wide') }}">
        @include('PageBuilder::front.partials.module-title', [
          'title' => $content['title'] ?? '',
          'subtitle' => $content['subtitle'] ?? '',
        ])

        @if ($hasImages)
          <div class="image-wrap{{ $pbSiLayout === 'columns' ? ' pb-si-columns' : '' }}">
            @foreach($content['images'] as $image)
              <a href="{{ $image['link']['link'] ?? 'javascript:void(0)' }}"@if($pbSiHoverAttrs) class="pb-si-item"@endif {!! $pbSiHoverAttrs !!}>
                <img src="{{ $image['image'] ?? '' }}" class="img-fluid w-100" alt="">
              </a>
            @endforeach
          </div>
        @elseif (request('design'))
          @include('PageBuilder::front.partials.module-empty', [
            'moduleClass' => 'single-image',
            'icon' => 'bi-image',
            'message' => __('PageBuilder::modules.no_image'),
          ])
        @endif
      </div>
    </div>
  </section>
@endif
