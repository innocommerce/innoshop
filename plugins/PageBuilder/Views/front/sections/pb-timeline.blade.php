@php
  /**
   * 成品区块包：pb-timeline —— 交替旅程时间轴（web-effects 039/004）。
   * 字段：title(locale-text) + items(list: year / title / text)。
   * 桌面：中央竖线 + 行交替镜像 + 菱形标记；移动端单栏靠左堆叠。
   */
  $items = is_array($content['items'] ?? null) ? $content['items'] : [];
  $title = trim((string) ($content['title'] ?? ''));
@endphp

@if (! empty($items) || pb_is_design_mode())
  <section class="pb-pack pb-timeline"{!! pb_effect_attrs($content) !!}>
    <div class="container">
      @if ($title !== '')
        <h2 class="pb-tl-title">{{ $title }}</h2>
      @endif

      @if (! empty($items))
        <ol class="pb-tl-list">
          @foreach ($items as $item)
            <li class="pb-tl-item">
              <div class="pb-tl-year">{{ $item['year'] ?? '' }}</div>
              <div class="pb-tl-body">
                <h3 class="pb-tl-heading">{{ $item['title'] ?? '' }}</h3>
                <p class="pb-tl-text">{{ $item['text'] ?? '' }}</p>
              </div>
            </li>
          @endforeach
        </ol>
      @elseif (pb_is_design_mode())
        @include('PageBuilder::front.partials.module-empty', [
          'moduleClass' => 'pb-timeline',
          'icon'        => 'bi-hourglass-split',
          'message'     => __('PageBuilder::common.no_content'),
        ])
      @endif
    </div>
  </section>
@endif
