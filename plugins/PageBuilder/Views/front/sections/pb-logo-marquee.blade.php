@php
  /**
   * 成品区块包：pb-logo-marquee —— logo 墙无缝跑马灯（web-effects 010）。
   * 字段：title(locale-text) + logos(list: image / name)。纯 CSS 动画，
   * 轨道内容 ×2 复制实现 translateX(-50%) 无缝循环，hover 暂停，边缘渐隐。
   */
  $logos = is_array($content['logos'] ?? null) ? $content['logos'] : [];
  $title = trim((string) ($content['title'] ?? ''));
@endphp

@if (! empty($logos) || pb_is_design_mode())
  <section class="pb-pack pb-logo-marquee"{!! pb_effect_attrs($content) !!}>
    <div class="container">
      @if ($title !== '')
        <h2 class="pb-mq-title">{{ $title }}</h2>
      @endif

      @if (! empty($logos))
        <div class="pb-mq-viewport">
          <div class="pb-mq-track">
            @foreach (array_merge($logos, $logos) as $logo)
              <figure class="pb-mq-item">
                <img src="{{ $logo['image'] ?? '' }}" alt="{{ $logo['name'] ?? '' }}" loading="lazy">
                @if (! empty($logo['name']))
                  <figcaption class="pb-mq-name">{{ $logo['name'] }}</figcaption>
                @endif
              </figure>
            @endforeach
          </div>
        </div>
      @elseif (pb_is_design_mode())
        @include('PageBuilder::front.partials.module-empty', [
          'moduleClass' => 'pb-logo-marquee',
          'icon'        => 'bi-people',
          'message'     => __('PageBuilder::modules.no_image'),
        ])
      @endif
    </div>
  </section>
@endif
