@php
  /**
   * 成品区块包：pb-compare-slider —— 前后对比跟随滑块（web-effects 020）。
   * 字段：before_image / after_image(image) + before_label / after_label(locale-text)。
   * 指针按住拖动分割线（after 层 clip-path 裁切），行 JS 在 sections.js。
   */
  $beforeImage   = (string) ($content['before_image'] ?? '');
  $afterImage    = (string) ($content['after_image'] ?? '');
  $beforeLabel   = trim((string) ($content['before_label'] ?? ''));
  $afterLabel    = trim((string) ($content['after_label'] ?? ''));
  $hasImages     = $beforeImage !== '' && $afterImage !== '';
@endphp

@if ($hasImages || pb_is_design_mode())
  <section class="pb-pack pb-compare-slider"{!! pb_effect_attrs($content) !!}>
    <div class="container">
      @if ($hasImages)
        <div class="pb-cmp" style="--pb-cmp-pos: 50%;">
          <img class="pb-cmp-img pb-cmp-before" src="{{ $beforeImage }}" alt="{{ $beforeLabel }}" loading="lazy">
          <img class="pb-cmp-img pb-cmp-after" src="{{ $afterImage }}" alt="{{ $afterLabel }}" loading="lazy">
          <span class="pb-cmp-handle" aria-hidden="true"></span>
          @if ($beforeLabel !== '')
            <span class="pb-cmp-label pb-cmp-label--before">{{ $beforeLabel }}</span>
          @endif
          @if ($afterLabel !== '')
            <span class="pb-cmp-label pb-cmp-label--after">{{ $afterLabel }}</span>
          @endif
        </div>
      @elseif (pb_is_design_mode())
        @include('PageBuilder::front.partials.module-empty', [
          'moduleClass' => 'pb-compare-slider',
          'icon'        => 'bi-sliders',
          'message'     => __('PageBuilder::modules.no_image'),
        ])
      @endif
    </div>
  </section>
@endif
