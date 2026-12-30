@php
  /**
   * 成品区块包：pb-expanding-panels —— 横向手风琴（web-effects 028）。
   * 字段：panels(list: image / title / text)。桌面 hover/focus 展开抢宽，
   * 移动端退化为纵向堆叠。纯 CSS，键盘可达（tabindex + focus-within）。
   */
  $panels = is_array($content['panels'] ?? null) ? $content['panels'] : [];
@endphp

@if (! empty($panels) || pb_is_design_mode())
  <section class="pb-pack pb-expanding-panels"{!! pb_effect_attrs($content) !!}>
    <div class="container">
      @if (! empty($panels))
        <ul class="pb-ep-list">
          @foreach ($panels as $panel)
            <li class="pb-ep-panel" tabindex="0">
              <img class="pb-ep-img" src="{{ $panel['image'] ?? '' }}" alt="{{ $panel['title'] ?? '' }}" loading="lazy">
              <div class="pb-ep-caption">
                <h3 class="pb-ep-title">{{ $panel['title'] ?? '' }}</h3>
                <p class="pb-ep-text">{{ $panel['text'] ?? '' }}</p>
              </div>
            </li>
          @endforeach
        </ul>
      @elseif (pb_is_design_mode())
        @include('PageBuilder::front.partials.module-empty', [
          'moduleClass' => 'pb-expanding-panels',
          'icon'        => 'bi-layout-sidebar-inset',
          'message'     => __('PageBuilder::common.no_content'),
        ])
      @endif
    </div>
  </section>
@endif
