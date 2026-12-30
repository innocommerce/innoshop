@php
  /**
   * 成品区块包：pb-stats-band —— 统计数字带（web-effects 008 countup 内建）。
   * 字段：title(locale-text) + stats(list: value / suffix / label) +
   * countup(select: on/空)。数字 HTML 先写终值保 SEO，进视口后滚动计数。
   */
  $stats   = is_array($content['stats'] ?? null) ? $content['stats'] : [];
  $title   = trim((string) ($content['title'] ?? ''));
  $countup = ($content['countup'] ?? 'on') === 'on';
@endphp

@if (! empty($stats) || pb_is_design_mode())
  <section class="pb-pack pb-stats-band"{!! pb_effect_attrs($content) !!}>
    <div class="container">
      @if ($title !== '')
        <h2 class="pb-stat-title">{{ $title }}</h2>
      @endif

      @if (! empty($stats))
        <dl class="pb-stat-list">
          @foreach ($stats as $stat)
            <div class="pb-stat">
              <dd class="pb-stat-value">
                <span{!! $countup ? ' data-pb-countup' : '' !!}>{{ $stat['value'] ?? '' }}</span><span class="pb-stat-suffix">{{ $stat['suffix'] ?? '' }}</span>
              </dd>
              <dt class="pb-stat-label">{{ $stat['label'] ?? '' }}</dt>
            </div>
          @endforeach
        </dl>
      @elseif (pb_is_design_mode())
        @include('PageBuilder::front.partials.module-empty', [
          'moduleClass' => 'pb-stats-band',
          'icon'        => 'bi-graph-up-arrow',
          'message'     => __('PageBuilder::common.no_content'),
        ])
      @endif
    </div>
  </section>
@endif
